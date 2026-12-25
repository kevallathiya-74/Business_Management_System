<?php

namespace App\Http\Controllers\Sales;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Sales\StoreSalesInvoiceRequest;
use App\Http\Requests\Sales\UpdateSalesInvoiceRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\Warehouse;
use App\Services\Sales\SalesInvoiceService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class SalesInvoiceController extends Controller
{
    use HandlesBranchScope;

    public function __construct(
        private readonly SalesInvoiceService $invoiceService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $branches = $this->accessibleBranches($user);
        $branchIds = $branches->pluck('id')->all();

        $warehouses = Warehouse::whereIn('branch_id', $branchIds ?: [0])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $filters = [
            'search' => trim($request->string('search')->toString()),
            'branch_id' => $request->string('branch_id')->toString(),
            'warehouse_id' => $request->string('warehouse_id')->toString(),
            'status' => $request->string('status')->toString(),
            'date_from' => $request->string('date_from')->toString(),
            'date_to' => $request->string('date_to')->toString(),
        ];

        if ($filters['branch_id'] !== '') {
            $this->authorizeBranch($user, (int) $filters['branch_id']);
        }

        $invoices = SalesInvoice::query()
            ->with(['customer', 'branch', 'warehouse'])
            ->whereIn('branch_id', $branchIds ?: [0])
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('invoice_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($filters['branch_id'] !== '', fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->when($filters['warehouse_id'] !== '', fn ($q) => $q->where('warehouse_id', (int) $filters['warehouse_id']))
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['date_from'] !== '', fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.invoices.index', compact('invoices', 'branches', 'warehouses', 'filters'));
    }

    public function create(Request $request): View
    {
        return view('sales.invoices.create', $this->salesFormPayloads($request->user()));
    }

    public function lookupByBarcode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'barcode' => ['required', 'string', 'max:80'],
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branchId = (int) $validated['branch_id'];
        $this->authorizeBranch($request->user(), $branchId);

        $barcode = trim($validated['barcode']);
        if ($barcode === '') {
            return response()->json([
                'message' => 'Invalid barcode.',
            ], 422);
        }

        $branch = Branch::findOrFail($branchId);

        $product = Product::with(['unit', 'hsnCode', 'gstRate'])
            ->where('business_id', $branch->business_id)
            ->where('barcode', $barcode)
            ->first();

        if (! $product) {
            return response()->json([
                'message' => 'Product not found.',
            ], 404);
        }

        if (! $product->is_active) {
            return response()->json([
                'message' => 'This product is unavailable.',
            ], 422);
        }

        return response()->json([
            'product' => [
                'id' => (string) $product->id,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'name' => $product->name,
                'unit' => $product->unit?->short_name ?? '',
                'hsn_code' => $product->hsnCode?->code ?? '',
                'selling_price' => (float) $product->selling_price,
                'cgst_rate' => (float) ($product->gstRate?->cgst_rate ?? 0),
                'sgst_rate' => (float) ($product->gstRate?->sgst_rate ?? 0),
                'igst_rate' => (float) ($product->gstRate?->igst_rate ?? 0),
                'cess_rate' => (float) ($product->gstRate?->cess_rate ?? 0),
            ],
        ]);
    }

    public function store(StoreSalesInvoiceRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $this->authorizeBranchAndWarehouse($user, (int) $data['branch_id'], (int) $data['warehouse_id']);

        try {
            $confirm = ($data['action'] ?? 'draft') === 'confirm';
            $invoice = $this->invoiceService->create($data, (int) $user->id, $confirm);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $confirm
            ? "Sales invoice {$invoice->invoice_number} confirmed and stock deducted."
            : "Sales invoice {$invoice->invoice_number} saved as draft.";

        return redirect()->route('sales-invoices.show', $invoice)->with('success', $message);
    }

    public function show(Request $request, SalesInvoice $salesInvoice): View
    {
        $this->authorizeBranch($request->user(), (int) $salesInvoice->branch_id);

        $salesInvoice->load([
            'business',
            'branch',
            'warehouse',
            'customer.addresses',
            'creator',
            'items.product',
            'items.unit',
            'returns',
            'creditNotes',
        ]);

        return view('sales.invoices.show', ['invoice' => $salesInvoice]);
    }

    public function edit(Request $request, SalesInvoice $salesInvoice): View|RedirectResponse
    {
        $user = $request->user();
        $this->authorizeBranch($user, (int) $salesInvoice->branch_id);

        if ($salesInvoice->status !== DocumentStatus::DRAFT) {
            return redirect()
                ->route('sales-invoices.show', $salesInvoice)
                ->with('error', 'Only draft sales invoices can be edited.');
        }

        $salesInvoice->load('items');

        return view('sales.invoices.edit', array_merge(
            ['invoice' => $salesInvoice],
            $this->salesFormPayloads($user)
        ));
    }

    public function update(UpdateSalesInvoiceRequest $request, SalesInvoice $salesInvoice): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeBranch($user, (int) $salesInvoice->branch_id);

        $data = $request->validated();
        $this->authorizeBranchAndWarehouse($user, (int) $data['branch_id'], (int) $data['warehouse_id']);

        try {
            $confirm = ($data['action'] ?? 'draft') === 'confirm';
            $invoice = $this->invoiceService->update($salesInvoice, $data, (int) $user->id, $confirm);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $confirm
            ? "Sales invoice {$invoice->invoice_number} confirmed and stock deducted."
            : "Sales invoice {$invoice->invoice_number} updated.";

        return redirect()->route('sales-invoices.show', $invoice)->with('success', $message);
    }

    public function confirm(Request $request, SalesInvoice $salesInvoice): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeBranch($user, (int) $salesInvoice->branch_id);

        try {
            $invoice = $this->invoiceService->confirm($salesInvoice, (int) $user->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('sales-invoices.show', $invoice)
            ->with('success', "Sales invoice {$invoice->invoice_number} confirmed and stock deducted.");
    }

    public function cancel(Request $request, SalesInvoice $salesInvoice): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeBranch($user, (int) $salesInvoice->branch_id);

        try {
            $invoice = $this->invoiceService->cancel($salesInvoice, (int) $user->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('sales-invoices.show', $invoice)
            ->with('success', "Sales invoice {$invoice->invoice_number} cancelled.");
    }

    public function destroy(Request $request, SalesInvoice $salesInvoice): RedirectResponse
    {
        $this->authorizeBranch($request->user(), (int) $salesInvoice->branch_id);

        if ($salesInvoice->status !== DocumentStatus::DRAFT) {
            return back()->with('error', 'Only draft sales invoices can be deleted.');
        }

        $number = $salesInvoice->invoice_number;
        $salesInvoice->delete();

        return redirect()->route('sales-invoices.index')->with('success', "Draft invoice {$number} deleted.");
    }

    public function print(Request $request, SalesInvoice $salesInvoice): View
    {
        $this->authorizeBranch($request->user(), (int) $salesInvoice->branch_id);

        $salesInvoice->load(['business', 'branch', 'warehouse', 'customer.addresses', 'items.product', 'items.unit']);

        return view('sales.invoices.print', ['invoice' => $salesInvoice]);
    }

    public function pdf(Request $request, SalesInvoice $salesInvoice): Response
    {
        $this->authorizeBranch($request->user(), (int) $salesInvoice->branch_id);

        $salesInvoice->load(['business', 'branch', 'warehouse', 'customer.addresses', 'items.product', 'items.unit']);

        $pdf = Pdf::loadView('sales.invoices.pdf', ['invoice' => $salesInvoice])
            ->setPaper('a4', 'portrait');

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $salesInvoice->invoice_number).'.pdf';

        return $pdf->download($filename);
    }
}
