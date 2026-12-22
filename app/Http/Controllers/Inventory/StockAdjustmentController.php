<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class StockAdjustmentController extends Controller
{
    use ResolvesWarehouseAccess;

    public function index(Request $request): View
    {
        Gate::authorize('stocks.view');

        $businessId = $this->resolveBusinessId($request);
        $warehouses = $this->accessibleWarehouses($request->user(), $businessId);
        $warehouseIds = $warehouses->pluck('id');

        $selectedWarehouseId = $request->filled('warehouse_id') ? $request->integer('warehouse_id') : null;
        if ($selectedWarehouseId !== null && ! $warehouseIds->contains($selectedWarehouseId)) {
            abort(403, 'You do not have access to this warehouse.');
        }

        $filterWarehouseIds = $selectedWarehouseId ? collect([$selectedWarehouseId]) : $warehouseIds;
        $status = (string) $request->input('status', '');
        $search = trim((string) $request->input('search', ''));

        $adjustments = StockAdjustment::query()
            ->with(['warehouse.branch', 'creator'])
            ->withCount('items')
            ->where('business_id', $businessId)
            ->whereIn('warehouse_id', $filterWarehouseIds)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sq) use ($search): void {
                    $sq->where('adjustment_number', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $statuses = DocumentStatus::cases();

        return view('inventory.adjustments.index', compact(
            'adjustments',
            'warehouses',
            'statuses',
            'selectedWarehouseId',
            'status',
            'search'
        ));
    }

    public function create(Request $request): View
    {
        Gate::authorize('stocks.adjust');

        $businessId = $this->resolveBusinessId($request);
        $warehouses = $this->accessibleWarehouses($request->user(), $businessId);

        $products = Product::query()
            ->with('unit')
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->where('track_inventory', true)
            ->orderBy('name')
            ->get();

        $stockSnapshot = Stock::query()
            ->whereIn('warehouse_id', $warehouses->pluck('id'))
            ->get(['warehouse_id', 'product_id', 'quantity', 'avg_cost'])
            ->mapWithKeys(fn (Stock $s) => ["{$s->warehouse_id}:{$s->product_id}" => [
                'quantity' => (float) $s->quantity,
                'avg_cost' => (float) $s->avg_cost,
            ]]);

        return view('inventory.adjustments.create', compact('warehouses', 'products', 'stockSnapshot'));
    }

    public function store(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        Gate::authorize('stocks.adjust');

        $businessId = $this->resolveBusinessId($request);
        $validated = $request->validated();
        $warehouse = $this->authorizeWarehouseAccess($request->user(), $businessId, (int) $validated['warehouse_id']);

        $adjustment = DB::transaction(function () use ($request, $businessId, $warehouse, $validated): StockAdjustment {
            $prefix = 'ADJ-' . now()->format('Ym') . '-';
            $lastNumber = StockAdjustment::withTrashed()
                ->where('business_id', $businessId)
                ->where('adjustment_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('adjustment_number');

            $nextSeq = $lastNumber ? ((int) substr($lastNumber, strlen($prefix))) + 1 : 1;
            $adjustmentNumber = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $adjustment = StockAdjustment::query()->create([
                'business_id' => $businessId,
                'branch_id' => $warehouse->branch_id,
                'warehouse_id' => $warehouse->id,
                'adjustment_number' => $adjustmentNumber,
                'adjustment_date' => $validated['adjustment_date'],
                'reason' => $validated['reason'],
                'status' => DocumentStatus::DRAFT,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($validated['items'] as $item) {
                $product = Product::query()
                    ->where('business_id', $businessId)
                    ->findOrFail($item['product_id']);

                $stock = Stock::query()
                    ->where('warehouse_id', $warehouse->id)
                    ->where('product_id', $product->id)
                    ->first();

                $qtyBefore = (float) ($stock?->quantity ?? 0);
                $qtyChange = (float) $item['quantity_change'];
                $unitCost = isset($item['unit_cost']) && $item['unit_cost'] !== ''
                    ? (float) $item['unit_cost']
                    : (float) ($stock && (float) $stock->avg_cost > 0 ? $stock->avg_cost : $product->purchase_price);

                StockAdjustmentItem::query()->create([
                    'stock_adjustment_id' => $adjustment->id,
                    'product_id' => $product->id,
                    'quantity_before' => $qtyBefore,
                    'quantity_change' => $qtyChange,
                    'quantity_after' => $qtyBefore + $qtyChange,
                    'unit_cost' => $unitCost,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $adjustment;
        });

        return redirect()
            ->route('stock-adjustments.show', $adjustment)
            ->with('success', "Stock adjustment {$adjustment->adjustment_number} saved as draft. Confirm it to apply stock changes.");
    }

    public function show(Request $request, StockAdjustment $stockAdjustment): View
    {
        Gate::authorize('stocks.view');

        $businessId = $this->resolveBusinessId($request);
        if ((int) $stockAdjustment->business_id !== $businessId) {
            abort(404);
        }

        $this->authorizeWarehouseAccess($request->user(), $businessId, (int) $stockAdjustment->warehouse_id);

        $stockAdjustment->load(['branch', 'warehouse', 'creator', 'items.product.unit']);

        return view('inventory.adjustments.show', compact('stockAdjustment'));
    }

    public function confirm(Request $request, StockAdjustment $stockAdjustment, StockService $stockService): RedirectResponse
    {
        Gate::authorize('stocks.adjust');

        $businessId = $this->resolveBusinessId($request);
        if ((int) $stockAdjustment->business_id !== $businessId) {
            abort(404);
        }

        $this->authorizeWarehouseAccess($request->user(), $businessId, (int) $stockAdjustment->warehouse_id);

        try {
            DB::transaction(function () use ($request, $stockAdjustment, $stockService, $businessId): void {
                $adjustment = StockAdjustment::query()
                    ->with('items.product')
                    ->lockForUpdate()
                    ->findOrFail($stockAdjustment->id);

                if ($adjustment->status !== DocumentStatus::DRAFT) {
                    throw new \RuntimeException('Only draft stock adjustments can be confirmed.');
                }

                foreach ($adjustment->items as $item) {
                    $qtyBefore = (float) $stockService->getAvailableStock($adjustment->warehouse_id, $item->product_id);
                    $qtyChange = (string) $item->quantity_change;

                    if (bccomp($qtyChange, '0', 4) > 0) {
                        $updatedStock = $stockService->addStock(
                            $businessId,
                            $adjustment->warehouse_id,
                            $item->product_id,
                            $qtyChange,
                            (string) $item->unit_cost,
                            StockMovementType::ADJUSTMENT_IN,
                            StockAdjustment::class,
                            $adjustment->id,
                            $adjustment->reason,
                            $request->user()->id
                        );
                    } else {
                        $absQty = ltrim($qtyChange, '-');
                        $updatedStock = $stockService->deductStock(
                            $businessId,
                            $adjustment->warehouse_id,
                            $item->product_id,
                            $absQty,
                            StockMovementType::ADJUSTMENT_OUT,
                            StockAdjustment::class,
                            $adjustment->id,
                            $adjustment->reason,
                            $request->user()->id,
                            (string) $item->unit_cost
                        );
                    }

                    $item->update([
                        'quantity_before' => $qtyBefore,
                        'quantity_after' => $updatedStock ? $updatedStock->quantity : $qtyBefore,
                    ]);
                }

                $adjustment->update(['status' => DocumentStatus::CONFIRMED]);
            });
        } catch (Throwable $e) {
            return redirect()
                ->route('stock-adjustments.show', $stockAdjustment)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('stock-adjustments.show', $stockAdjustment)
            ->with('success', "Stock adjustment {$stockAdjustment->adjustment_number} confirmed and stock updated.");
    }
}
