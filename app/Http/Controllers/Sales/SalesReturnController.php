<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreSalesReturnRequest;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Services\Sales\SalesReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class SalesReturnController extends Controller
{
    use HandlesBranchScope;

    public function __construct(
        private readonly SalesReturnService $returnService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $branches = $this->accessibleBranches($user);
        $branchIds = $branches->pluck('id')->all();

        $filters = [
            'search' => trim($request->string('search')->toString()),
            'branch_id' => $request->string('branch_id')->toString(),
            'status' => $request->string('status')->toString(),
        ];

        if ($filters['branch_id'] !== '') {
            $this->authorizeBranch($user, (int) $filters['branch_id']);
        }

        $returns = SalesReturn::query()
            ->with(['customer', 'branch', 'warehouse', 'salesInvoice', 'creditNotes'])
            ->whereIn('branch_id', $branchIds ?: [0])
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('return_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($filters['branch_id'] !== '', fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.returns.index', compact('returns', 'branches', 'filters'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $payloads = $this->salesFormPayloads($user);

        $sourceInvoice = null;
        if ($invoiceId = $request->integer('sales_invoice_id')) {
            $sourceInvoice = SalesInvoice::with('items')->find($invoiceId);
            if ($sourceInvoice) {
                $this->authorizeBranch($user, (int) $sourceInvoice->branch_id);
            }
        }

        return view('sales.returns.create', array_merge($payloads, [
            'sourceInvoice' => $sourceInvoice,
        ]));
    }

    public function store(StoreSalesReturnRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $this->authorizeBranchAndWarehouse($user, (int) $data['branch_id'], (int) $data['warehouse_id']);

        if (! empty($data['sales_invoice_id'])) {
            $invoice = SalesInvoice::findOrFail((int) $data['sales_invoice_id']);
            $this->authorizeBranch($user, (int) $invoice->branch_id);
        }

        try {
            $confirm = ($data['action'] ?? 'confirm') === 'confirm';
            $generateCreditNote = (bool) ($data['generate_credit_note'] ?? true);
            $salesReturn = $this->returnService->create($data, (int) $user->id, $confirm, $generateCreditNote);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $confirm
            ? "Sales return {$salesReturn->return_number} confirmed and stock restored."
            : "Sales return {$salesReturn->return_number} saved as draft.";

        return redirect()->route('sales-returns.show', $salesReturn)->with('success', $message);
    }

    public function show(Request $request, SalesReturn $salesReturn): View
    {
        $this->authorizeBranch($request->user(), (int) $salesReturn->branch_id);

        $salesReturn->load([
            'business',
            'branch',
            'warehouse',
            'customer',
            'salesInvoice',
            'creator',
            'items.product',
            'items.unit',
            'creditNotes',
        ]);

        return view('sales.returns.show', compact('salesReturn'));
    }

    public function confirm(Request $request, SalesReturn $salesReturn): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeBranch($user, (int) $salesReturn->branch_id);

        try {
            $generateCreditNote = $request->boolean('generate_credit_note', true);
            $salesReturn = $this->returnService->confirm($salesReturn, (int) $user->id, $generateCreditNote);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('sales-returns.show', $salesReturn)
            ->with('success', "Sales return {$salesReturn->return_number} confirmed and stock restored.");
    }
}
