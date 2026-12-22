<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\SalesCreditNote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SalesCreditNoteController extends Controller
{
    use HandlesBranchScope;

    public function index(Request $request): View
    {
        $user = $request->user();
        $branches = $this->accessibleBranches($user);
        $branchIds = $branches->pluck('id')->all();

        $filters = [
            'search' => trim($request->string('search')->toString()),
            'branch_id' => $request->string('branch_id')->toString(),
        ];

        if ($filters['branch_id'] !== '') {
            $this->authorizeBranch($user, (int) $filters['branch_id']);
        }

        $creditNotes = SalesCreditNote::query()
            ->with(['customer', 'branch', 'salesReturn', 'salesInvoice'])
            ->whereIn('branch_id', $branchIds ?: [0])
            ->when($filters['search'] !== '', function ($q) use ($filters) {
                $term = $filters['search'];
                $q->where(function ($sub) use ($term) {
                    $sub->where('credit_note_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($filters['branch_id'] !== '', fn ($q) => $q->where('branch_id', (int) $filters['branch_id']))
            ->orderByDesc('credit_note_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.credit-notes.index', compact('creditNotes', 'branches', 'filters'));
    }

    public function show(Request $request, SalesCreditNote $salesCreditNote): View
    {
        $this->authorizeBranch($request->user(), (int) $salesCreditNote->branch_id);

        $salesCreditNote->load([
            'business',
            'branch',
            'customer.addresses',
            'salesReturn.items.product',
            'salesReturn.items.unit',
            'salesInvoice',
            'creator',
        ]);

        return view('sales.credit-notes.show', ['creditNote' => $salesCreditNote]);
    }

    public function print(Request $request, SalesCreditNote $salesCreditNote): View
    {
        $this->authorizeBranch($request->user(), (int) $salesCreditNote->branch_id);

        $salesCreditNote->load([
            'business',
            'branch',
            'customer.addresses',
            'salesReturn.items.product',
            'salesReturn.items.unit',
            'salesInvoice',
        ]);

        return view('sales.credit-notes.print', ['creditNote' => $salesCreditNote]);
    }

    public function pdf(Request $request, SalesCreditNote $salesCreditNote): Response
    {
        $this->authorizeBranch($request->user(), (int) $salesCreditNote->branch_id);

        $salesCreditNote->load([
            'business',
            'branch',
            'customer.addresses',
            'salesReturn.items.product',
            'salesReturn.items.unit',
            'salesInvoice',
        ]);

        $pdf = Pdf::loadView('sales.credit-notes.pdf', ['creditNote' => $salesCreditNote])
            ->setPaper('a4', 'portrait');

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', $salesCreditNote->credit_note_number) . '.pdf';

        return $pdf->download($filename);
    }
}
