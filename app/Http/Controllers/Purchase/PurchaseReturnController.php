<?php

namespace App\Http\Controllers\Purchase;

use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\StorePurchaseReturnRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\Supplier;
use App\Models\User;
use App\Services\GST\GstCalculatorService;
use App\Services\Inventory\StockService;
use App\Services\Purchase\ResolvesBranchAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use RuntimeException;

class PurchaseReturnController extends Controller
{
    use ResolvesBranchAccess;

    public function __construct(
        private readonly StockService $stockService,
        private readonly GstCalculatorService $gstCalculator,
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

        if ($branchId !== null && ! in_array($branchId, $accessibleBranchIds, true)) {
            abort(403, 'You do not have access to this branch.');
        }

        $returns = PurchaseReturn::query()
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $accessibleBranchIds)
            ->with(['branch', 'warehouse', 'supplier', 'purchaseInvoice'])
            ->when($branchId !== null, fn ($q) => $q->where('branch_id', $branchId))
            ->when($supplierId !== null, fn ($q) => $q->where('supplier_id', $supplierId))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('return_number', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $suppliers = Supplier::query()
            ->where('business_id', $businessId)
            ->orderBy('name')
            ->get(['id', 'name', 'company_name']);

        $statuses = DocumentStatus::cases();

        return view('purchases.returns.index', compact(
            'returns',
            'branches',
            'suppliers',
            'statuses',
            'search',
            'branchId',
            'supplierId',
            'status'
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('purchases.return');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $accessibleBranchIds = $this->accessibleBranchIds($user, $businessId);
        $branches = $this->accessibleBranches($user, $businessId);
        $warehouses = $this->accessibleWarehouses($user, $businessId);
        $defaultBranchId = $this->resolveActiveBranchId($user, $businessId);

        $suppliers = Supplier::query()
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
                    'state_code' => $address?->state_code ?? '',
                ];
            })
            ->all();

        $invoices = PurchaseInvoice::query()
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $accessibleBranchIds)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->orderByDesc('invoice_date')
            ->limit(100)
            ->get(['id', 'invoice_number', 'supplier_id', 'branch_id', 'warehouse_id']);

        $products = Product::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->with(['unit', 'gstRate'])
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
                    'purchase_price' => (float) $product->purchase_price,
                    'gst_percent' => $gstPercent,
                    'cess_percent' => (float) ($gstRate?->cess_rate ?? 0),
                ];
            })
            ->all();

        return view('purchases.returns.create', compact(
            'branches',
            'warehouses',
            'defaultBranchId',
            'suppliers',
            'invoices',
            'products'
        ));
    }

    public function store(StorePurchaseReturnRequest $request): RedirectResponse
    {
        Gate::authorize('purchases.return');

        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $validated = $request->validated();

        $branch = $this->authorizeBranchAccess($user, $businessId, (int) $validated['branch_id']);
        $warehouse = $this->authorizeWarehouseAccess($user, $businessId, $branch->id, (int) $validated['warehouse_id']);
        $confirmImmediately = ($validated['action'] ?? 'draft') === 'confirm';

        try {
            $purchaseReturn = DB::transaction(function () use (
                $businessId,
                $branch,
                $warehouse,
                $user,
                $validated,
                $confirmImmediately
            ): PurchaseReturn {
                $supplier = Supplier::query()
                    ->where('business_id', $businessId)
                    ->where('is_active', true)
                    ->with('addresses')
                    ->findOrFail((int) $validated['supplier_id']);

                if (! empty($validated['purchase_invoice_id'])) {
                    PurchaseInvoice::query()
                        ->where('business_id', $businessId)
                        ->where('branch_id', $branch->id)
                        ->where('supplier_id', $supplier->id)
                        ->findOrFail((int) $validated['purchase_invoice_id']);
                }

                $supplierStateCode = $supplier->addresses->firstWhere('is_default', true)?->state_code
                    ?? $supplier->addresses->first()?->state_code;

                $isInterstate = $this->gstCalculator->isInterstate($supplierStateCode, $branch->state_code);

                $productIds = collect($validated['items'])->pluck('product_id')->map(fn ($id) => (int) $id)->unique()->all();
                $products = Product::query()
                    ->where('business_id', $businessId)
                    ->with(['gstRate', 'unit'])
                    ->whereIn('id', $productIds)
                    ->get()
                    ->keyBy('id');

                $itemsPayload = [];
                $calculatedLines = [];

                foreach ($validated['items'] as $rawItem) {
                    $product = $products->get((int) $rawItem['product_id']);
                    if (! $product) {
                        throw new RuntimeException('Selected product does not belong to this business.');
                    }

                    $gstRate = $product->gstRate;
                    $gstPercent = $gstRate
                        ? (string) ((float) $gstRate->igst_rate > 0 ? $gstRate->igst_rate : ((float) $gstRate->cgst_rate + (float) $gstRate->sgst_rate))
                        : '0';
                    $cessPercent = $gstRate ? (string) $gstRate->cess_rate : '0';

                    $line = $this->gstCalculator->calculateLine(
                        quantity: $rawItem['quantity'],
                        unitPrice: $rawItem['unit_cost'],
                        gstRatePercent: $gstPercent,
                        isInterstate: $isInterstate,
                        isTaxInclusive: false,
                        discountPercent: '0',
                        discountAmount: '0',
                        cessRatePercent: $cessPercent,
                    );

                    $calculatedLines[] = $line;

                    $itemsPayload[] = [
                        'product_id' => $product->id,
                        'unit_id' => $product->unit_id,
                        'quantity' => number_format((float) $rawItem['quantity'], 4, '.', ''),
                        'unit_cost' => number_format((float) $rawItem['unit_cost'], 4, '.', ''),
                        'taxable_amount' => $line['taxable_amount'],
                        'cgst_rate' => $line['cgst_rate'],
                        'sgst_rate' => $line['sgst_rate'],
                        'igst_rate' => $line['igst_rate'],
                        'cess_rate' => $line['cess_rate'],
                        'cgst_amount' => $line['cgst_amount'],
                        'sgst_amount' => $line['sgst_amount'],
                        'igst_amount' => $line['igst_amount'],
                        'cess_amount' => $line['cess_amount'],
                        'total_amount' => $line['total_amount'],
                    ];
                }

                $docTotals = $this->gstCalculator->calculateDocument($calculatedLines, false);
                $returnNumber = $this->generateReturnNumber($businessId, $branch);

                $purchaseReturn = PurchaseReturn::create([
                    'business_id' => $businessId,
                    'branch_id' => $branch->id,
                    'warehouse_id' => $warehouse->id,
                    'supplier_id' => $supplier->id,
                    'purchase_invoice_id' => $validated['purchase_invoice_id'] ?? null,
                    'return_number' => $returnNumber,
                    'return_date' => $validated['return_date'],
                    'status' => $confirmImmediately ? DocumentStatus::CONFIRMED->value : DocumentStatus::DRAFT->value,
                    'is_interstate' => $isInterstate,
                    'subtotal' => $docTotals['subtotal'],
                    'taxable_amount' => $docTotals['taxable_amount'],
                    'cgst_amount' => $docTotals['cgst_amount'],
                    'sgst_amount' => $docTotals['sgst_amount'],
                    'igst_amount' => $docTotals['igst_amount'],
                    'cess_amount' => $docTotals['cess_amount'],
                    'total_tax' => $docTotals['total_tax'],
                    'total_amount' => $docTotals['total_amount'],
                    'reason' => $validated['reason'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => $user->id,
                ]);

                foreach ($itemsPayload as $item) {
                    $purchaseReturn->items()->create($item);
                }

                if ($confirmImmediately) {
                    $purchaseReturn->load('items');
                    $this->deductStockForReturn($purchaseReturn, $user);
                }

                return $purchaseReturn;
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $message = $confirmImmediately
            ? "Purchase return {$purchaseReturn->return_number} confirmed and stock deducted."
            : "Purchase return {$purchaseReturn->return_number} saved as draft.";

        return redirect()
            ->route('purchase-returns.show', $purchaseReturn)
            ->with('success', $message);
    }

    public function show(Request $request, PurchaseReturn $purchaseReturn): View
    {
        Gate::authorize('purchases.view');

        $this->authorizeReturnAccess($request, $purchaseReturn);
        $purchaseReturn->load(['branch', 'warehouse', 'supplier', 'purchaseInvoice', 'creator', 'items.product', 'items.unit']);

        return view('purchases.returns.show', ['purchaseReturn' => $purchaseReturn]);
    }

    public function confirm(Request $request, PurchaseReturn $purchaseReturn): RedirectResponse
    {
        Gate::authorize('purchases.return');

        $this->authorizeReturnAccess($request, $purchaseReturn);

        try {
            DB::transaction(function () use ($purchaseReturn, $request): void {
                $locked = PurchaseReturn::query()
                    ->with('items')
                    ->whereKey($purchaseReturn->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($locked->status !== DocumentStatus::DRAFT) {
                    throw new RuntimeException('Only draft purchase returns can be confirmed.');
                }

                $this->deductStockForReturn($locked, $request->user());
                $locked->update(['status' => DocumentStatus::CONFIRMED->value]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('purchase-returns.show', $purchaseReturn)
            ->with('success', "Purchase return {$purchaseReturn->return_number} confirmed and stock deducted.");
    }

    public function destroy(Request $request, PurchaseReturn $purchaseReturn): RedirectResponse
    {
        Gate::authorize('purchases.delete');

        $this->authorizeReturnAccess($request, $purchaseReturn);

        if ($purchaseReturn->status !== DocumentStatus::DRAFT) {
            return back()->with('error', 'Only draft purchase returns can be deleted.');
        }

        $number = $purchaseReturn->return_number;
        $purchaseReturn->items()->delete();
        $purchaseReturn->delete();

        return redirect()
            ->route('purchase-returns.index')
            ->with('success', "Purchase return {$number} deleted.");
    }

    private function deductStockForReturn(PurchaseReturn $purchaseReturn, User $user): void
    {
        foreach ($purchaseReturn->items as $item) {
            $this->stockService->deductStock(
                businessId: (int) $purchaseReturn->business_id,
                warehouseId: (int) $purchaseReturn->warehouse_id,
                productId: (int) $item->product_id,
                quantity: $item->quantity,
                movementType: StockMovementType::PURCHASE_RETURN,
                referenceType: 'purchase_return',
                referenceId: (int) $purchaseReturn->id,
                notes: "Purchase Return {$purchaseReturn->return_number}",
                createdBy: $user->id,
                unitCost: $item->unit_cost,
            );
        }
    }

    private function authorizeReturnAccess(Request $request, PurchaseReturn $purchaseReturn): void
    {
        $businessId = $this->resolveBusinessId($request);

        if ((int) $purchaseReturn->business_id !== $businessId) {
            abort(403);
        }

        $this->authorizeBranchAccess($request->user(), $businessId, (int) $purchaseReturn->branch_id);
    }

    private function generateReturnNumber(int $businessId, Branch $branch): string
    {
        $prefix = 'PRET-'.strtoupper($branch->code).'-'.now()->format('Ym').'-';

        $latest = PurchaseReturn::withTrashed()
            ->where('business_id', $businessId)
            ->where('return_number', 'like', "{$prefix}%")
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('return_number');

        $nextSeq = 1;
        if ($latest && preg_match('/(\d+)$/', $latest, $matches)) {
            $nextSeq = ((int) $matches[1]) + 1;
        }

        return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
    }
}
