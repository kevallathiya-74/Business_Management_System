<?php

namespace App\Http\Controllers\Purchase;

use App\Enums\DocumentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\StorePurchaseInvoiceRequest;
use App\Http\Requests\Purchase\UpdatePurchaseInvoiceRequest;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Services\Purchase\PurchaseInvoiceService;
use App\Services\Purchase\ResolvesBranchAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class PurchaseInvoiceController extends Controller
{
    use ResolvesBranchAccess;

    public function __construct(
        private readonly PurchaseInvoiceService $purchaseInvoiceService,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('purchases.view');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $accessibleBranchIds = $this->accessibleBranchIds($user, $businessId);
        $branches = $this->accessibleBranches($user, $businessId);

        $search = trim((string) $request->input('search', ''));
        $branchId = $request->filled('branch_id') ? (int) $request->input('branch_id') : null;
        $supplierId = $request->filled('supplier_id') ? (int) $request->input('supplier_id') : null;
        $status = (string) $request->input('status', '');
        $fromDate = (string) $request->input('from_date', '');
        $toDate = (string) $request->input('to_date', '');

        if ($branchId !== null && ! in_array($branchId, $accessibleBranchIds, true)) {
            abort(403, 'You do not have access to this branch.');
        }

        $invoices = PurchaseInvoice::query()
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $accessibleBranchIds)
            ->with(['branch', 'warehouse', 'supplier'])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->when($supplierId !== null, fn ($q) => $q->where('supplier_id', $supplierId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($fromDate !== '', fn ($q) => $q->whereDate('invoice_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('invoice_date', '<=', $toDate))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('supplier_invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $suppliers = Supplier::query()
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->get(['id', 'name', 'company_name']);

        $statuses = DocumentStatus::cases();

        return view('purchases.invoices.index', compact(
            'invoices',
            'branches',
            'suppliers',
            'statuses',
            'search',
            'branchId',
            'supplierId',
            'status',
            'fromDate',
            'toDate'
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('purchases.create');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $branches = $this->accessibleBranches($user, $businessId);
        $warehouses = $this->accessibleWarehouses($user, $businessId);
        $defaultBranchId = $this->resolveActiveBranchId($user, $businessId);

        $suppliers = $this->loadSuppliersForForm($businessId);
        $products = $this->loadProductsForForm($businessId);

        return view('purchases.invoices.create', compact(
            'branches',
            'warehouses',
            'defaultBranchId',
            'suppliers',
            'products'
        ));
    }

    public function store(StorePurchaseInvoiceRequest $request): RedirectResponse
    {
        Gate::authorize('purchases.create');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $validated = $request->validated();

        $branch = $this->authorizeBranchAccess($user, $businessId, (int) $validated['branch_id']);
        $warehouse = $this->authorizeWarehouseAccess($user, $businessId, $branch->id, (int) $validated['warehouse_id']);
        $confirmImmediately = ($validated['action'] ?? 'draft') === 'confirm';

        try {
            $invoice = $this->purchaseInvoiceService->create(
                $businessId,
                $branch,
                $warehouse,
                $user,
                $validated,
                $confirmImmediately
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $confirmImmediately
            ? "Purchase invoice {$invoice->invoice_number} confirmed and stock updated."
            : "Purchase invoice {$invoice->invoice_number} saved as draft.";

        return redirect()
            ->route('purchase-invoices.show', $invoice)
            ->with('success', $message);
    }

    public function show(Request $request, PurchaseInvoice $purchaseInvoice): View
    {
        Gate::authorize('purchases.view');

        $this->authorizeInvoiceAccess($request, $purchaseInvoice);
        $purchaseInvoice->load(['business', 'branch', 'warehouse', 'supplier.addresses', 'creator', 'items.product', 'items.unit', 'returns']);

        return view('purchases.invoices.show', ['invoice' => $purchaseInvoice]);
    }

    public function edit(Request $request, PurchaseInvoice $purchaseInvoice): View|RedirectResponse
    {
        Gate::authorize('purchases.edit');

        $this->authorizeInvoiceAccess($request, $purchaseInvoice);

        if ($purchaseInvoice->status !== DocumentStatus::DRAFT) {
            return redirect()
                ->route('purchase-invoices.show', $purchaseInvoice)
                ->with('error', 'Only draft purchase invoices can be edited.');
        }

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $branches = $this->accessibleBranches($user, $businessId);
        $warehouses = $this->accessibleWarehouses($user, $businessId);
        $suppliers = $this->loadSuppliersForForm($businessId);
        $products = $this->loadProductsForForm($businessId);

        $purchaseInvoice->load('items');

        return view('purchases.invoices.edit', [
            'invoice' => $purchaseInvoice,
            'branches' => $branches,
            'warehouses' => $warehouses,
            'suppliers' => $suppliers,
            'products' => $products,
        ]);
    }

    public function update(UpdatePurchaseInvoiceRequest $request, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        Gate::authorize('purchases.edit');

        $this->authorizeInvoiceAccess($request, $purchaseInvoice);

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $validated = $request->validated();

        $branch = $this->authorizeBranchAccess($user, $businessId, (int) $validated['branch_id']);
        $warehouse = $this->authorizeWarehouseAccess($user, $businessId, $branch->id, (int) $validated['warehouse_id']);

        try {
            $invoice = $this->purchaseInvoiceService->updateDraft($purchaseInvoice, $branch, $warehouse, $validated);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('purchase-invoices.show', $invoice)
            ->with('success', "Purchase invoice {$invoice->invoice_number} updated.");
    }

    public function confirm(Request $request, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        Gate::authorize('purchases.edit');

        $this->authorizeInvoiceAccess($request, $purchaseInvoice);

        try {
            $invoice = $this->purchaseInvoiceService->confirm($purchaseInvoice, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('purchase-invoices.show', $invoice)
            ->with('success', "Purchase invoice {$invoice->invoice_number} confirmed and stock updated.");
    }

    public function cancel(Request $request, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        Gate::authorize('purchases.edit');

        $this->authorizeInvoiceAccess($request, $purchaseInvoice);

        try {
            $invoice = $this->purchaseInvoiceService->cancel($purchaseInvoice, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('purchase-invoices.show', $invoice)
            ->with('success', "Purchase invoice {$invoice->invoice_number} cancelled.");
    }

    public function destroy(Request $request, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        Gate::authorize('purchases.delete');

        $this->authorizeInvoiceAccess($request, $purchaseInvoice);

        if ($purchaseInvoice->status !== DocumentStatus::DRAFT) {
            return back()->with('error', 'Only draft purchase invoices can be deleted.');
        }

        $number = $purchaseInvoice->invoice_number;
        $purchaseInvoice->items()->delete();
        $purchaseInvoice->delete();

        return redirect()
            ->route('purchase-invoices.index')
            ->with('success', "Purchase invoice {$number} deleted.");
    }

    public function print(Request $request, PurchaseInvoice $purchaseInvoice): View
    {
        Gate::authorize('purchases.view');

        $this->authorizeInvoiceAccess($request, $purchaseInvoice);
        $purchaseInvoice->load(['business', 'branch', 'warehouse', 'supplier.addresses', 'creator', 'items.product', 'items.unit']);

        return view('purchases.invoices.print', ['invoice' => $purchaseInvoice]);
    }

    private function authorizeInvoiceAccess(Request $request, PurchaseInvoice $invoice): void
    {
        $businessId = $this->resolveBusinessId($request);

        if ((int) $invoice->business_id !== $businessId) {
            abort(403);
        }

        $this->authorizeBranchAccess($request->user(), $businessId, (int) $invoice->branch_id);
    }

    private function loadSuppliersForForm(int $businessId): array
    {
        return Supplier::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->with('addresses')
            ->orderBy('name')
            ->get()
            ->map(function (Supplier $supplier): array {
                $address = $supplier->addresses->firstWhere('is_default', true) ?? $supplier->addresses->first();

                return [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'company_name' => $supplier->company_name,
                    'gstin' => $supplier->gstin,
                    'state_code' => $address?->state_code ?? '',
                ];
            })
            ->all();
    }

    private function loadProductsForForm(int $businessId): array
    {
        return Product::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->with(['unit', 'gstRate', 'hsnCode'])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product): array {
                $gstRate = $product->gstRate;
                $gstPercent = $gstRate
                    ? ((float) $gstRate->igst_rate > 0 ? (float) $gstRate->igst_rate : ((float) $gstRate->cgst_rate + (float) $gstRate->sgst_rate))
                    : 0.0;

                return [
                    'id' => $product->id,
                    'sku' => $product->sku,
                    'name' => $product->name,
                    'unit' => $product->unit?->short_name ?? '',
                    'hsn_code' => $product->hsnCode?->code ?? '',
                    'purchase_price' => (float) $product->purchase_price,
                    'gst_percent' => $gstPercent,
                    'cess_percent' => (float) ($gstRate?->cess_rate ?? 0),
                ];
            })
            ->all();
    }
}
