<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockTransferRequest;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class StockTransferController extends Controller
{
    use ResolvesWarehouseAccess;

    public function index(Request $request): View
    {
        Gate::authorize('stocks.view');

        $businessId = $this->resolveBusinessId($request);
        $warehouses = $this->accessibleWarehouses($request->user(), $businessId);
        $warehouseIds = $warehouses->pluck('id');

        $status = (string) $request->input('status', '');
        $search = trim((string) $request->input('search', ''));

        $transfers = StockTransfer::query()
            ->with(['fromWarehouse.branch', 'toWarehouse.branch', 'creator'])
            ->withCount('items')
            ->where('business_id', $businessId)
            ->where(function ($q) use ($warehouseIds): void {
                $q->whereIn('from_warehouse_id', $warehouseIds)
                    ->orWhereIn('to_warehouse_id', $warehouseIds);
            })
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('transfer_number', 'like', "%{$search}%"))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $statuses = StockTransferStatus::cases();

        return view('inventory.transfers.index', compact('transfers', 'statuses', 'status', 'search'));
    }

    public function create(Request $request): View
    {
        Gate::authorize('stocks.transfer');

        $businessId = $this->resolveBusinessId($request);
        $fromWarehouses = $this->accessibleWarehouses($request->user(), $businessId);
        $toWarehouses = Warehouse::query()
            ->with('branch')
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $products = Product::query()
            ->with('unit')
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->where('track_inventory', true)
            ->orderBy('name')
            ->get();

        $stockSnapshot = Stock::query()
            ->whereIn('warehouse_id', $fromWarehouses->pluck('id'))
            ->get(['warehouse_id', 'product_id', 'quantity', 'avg_cost'])
            ->mapWithKeys(fn (Stock $s) => ["{$s->warehouse_id}:{$s->product_id}" => [
                'quantity' => (float) $s->quantity,
                'avg_cost' => (float) $s->avg_cost,
            ]]);

        return view('inventory.transfers.create', compact(
            'fromWarehouses',
            'toWarehouses',
            'products',
            'stockSnapshot'
        ));
    }

    public function store(StoreStockTransferRequest $request): RedirectResponse
    {
        Gate::authorize('stocks.transfer');

        $businessId = $this->resolveBusinessId($request);
        $validated = $request->validated();

        $fromWarehouse = $this->authorizeWarehouseAccess($request->user(), $businessId, (int) $validated['from_warehouse_id']);
        $toWarehouse = Warehouse::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->findOrFail($validated['to_warehouse_id']);

        $transfer = DB::transaction(function () use ($request, $businessId, $fromWarehouse, $toWarehouse, $validated): StockTransfer {
            $prefix = 'TRF-' . now()->format('Ym') . '-';
            $lastNumber = StockTransfer::withTrashed()
                ->where('business_id', $businessId)
                ->where('transfer_number', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->value('transfer_number');

            $nextSeq = $lastNumber ? ((int) substr($lastNumber, strlen($prefix))) + 1 : 1;
            $transferNumber = $prefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $transfer = StockTransfer::query()->create([
                'business_id' => $businessId,
                'from_warehouse_id' => $fromWarehouse->id,
                'to_warehouse_id' => $toWarehouse->id,
                'transfer_number' => $transferNumber,
                'transfer_date' => $validated['transfer_date'],
                'status' => StockTransferStatus::DRAFT,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($validated['items'] as $item) {
                $product = Product::query()
                    ->where('business_id', $businessId)
                    ->findOrFail($item['product_id']);

                $avgCost = Stock::query()
                    ->where('warehouse_id', $fromWarehouse->id)
                    ->where('product_id', $product->id)
                    ->value('avg_cost');

                StockTransferItem::query()->create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_cost' => $avgCost ?? $product->purchase_price,
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            return $transfer;
        });

        return redirect()
            ->route('stock-transfers.show', $transfer)
            ->with('success', "Stock transfer {$transfer->transfer_number} created as draft.");
    }

    public function show(Request $request, StockTransfer $stockTransfer): View
    {
        Gate::authorize('stocks.view');

        $businessId = $this->resolveBusinessId($request);
        if ((int) $stockTransfer->business_id !== $businessId) {
            abort(404);
        }

        $branchIds = $this->accessibleBranchIds($request->user(), $businessId);
        $stockTransfer->load(['fromWarehouse.branch', 'toWarehouse.branch', 'creator', 'items.product.unit']);

        $hasFromAccess = $branchIds->contains($stockTransfer->fromWarehouse->branch_id);
        $hasToAccess = $branchIds->contains($stockTransfer->toWarehouse->branch_id);

        if (! $hasFromAccess && ! $hasToAccess) {
            abort(403, 'You do not have access to this stock transfer.');
        }

        return view('inventory.transfers.show', compact('stockTransfer', 'hasFromAccess', 'hasToAccess'));
    }

    public function dispatch(Request $request, StockTransfer $stockTransfer, StockService $stockService): RedirectResponse
    {
        Gate::authorize('stocks.transfer');

        $businessId = $this->resolveBusinessId($request);
        if ((int) $stockTransfer->business_id !== $businessId) {
            abort(404);
        }

        $this->authorizeWarehouseAccess($request->user(), $businessId, (int) $stockTransfer->from_warehouse_id);

        try {
            DB::transaction(function () use ($request, $stockTransfer, $stockService, $businessId): void {
                $transfer = StockTransfer::query()
                    ->with('items')
                    ->lockForUpdate()
                    ->findOrFail($stockTransfer->id);

                if ($transfer->status !== StockTransferStatus::DRAFT) {
                    throw new \RuntimeException('Only draft transfers can be dispatched.');
                }

                foreach ($transfer->items as $item) {
                    $unitCost = $stockService->getAverageCost($transfer->from_warehouse_id, $item->product_id);

                    $stockService->deductStock(
                        $businessId,
                        $transfer->from_warehouse_id,
                        $item->product_id,
                        (string) $item->quantity,
                        StockMovementType::TRANSFER_OUT,
                        StockTransfer::class,
                        $transfer->id,
                        "Transfer {$transfer->transfer_number} dispatched",
                        $request->user()->id,
                        $unitCost
                    );

                    $item->update(['unit_cost' => $unitCost]);
                }

                $transfer->update(['status' => StockTransferStatus::IN_TRANSIT]);
            });
        } catch (Throwable $e) {
            return redirect()
                ->route('stock-transfers.show', $stockTransfer)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('stock-transfers.show', $stockTransfer)
            ->with('success', "Stock transfer {$stockTransfer->transfer_number} dispatched and stock deducted from source warehouse.");
    }

    public function receive(Request $request, StockTransfer $stockTransfer, StockService $stockService): RedirectResponse
    {
        Gate::authorize('stocks.transfer');

        $businessId = $this->resolveBusinessId($request);
        if ((int) $stockTransfer->business_id !== $businessId) {
            abort(404);
        }

        $this->authorizeWarehouseAccess($request->user(), $businessId, (int) $stockTransfer->to_warehouse_id);

        try {
            DB::transaction(function () use ($request, $stockTransfer, $stockService, $businessId): void {
                $transfer = StockTransfer::query()
                    ->with('items')
                    ->lockForUpdate()
                    ->findOrFail($stockTransfer->id);

                if ($transfer->status !== StockTransferStatus::IN_TRANSIT) {
                    throw new \RuntimeException('Only in-transit transfers can be received.');
                }

                foreach ($transfer->items as $item) {
                    $stockService->addStock(
                        $businessId,
                        $transfer->to_warehouse_id,
                        $item->product_id,
                        (string) $item->quantity,
                        (string) $item->unit_cost,
                        StockMovementType::TRANSFER_IN,
                        StockTransfer::class,
                        $transfer->id,
                        "Transfer {$transfer->transfer_number} received",
                        $request->user()->id
                    );
                }

                $transfer->update(['status' => StockTransferStatus::RECEIVED]);
            });
        } catch (Throwable $e) {
            return redirect()
                ->route('stock-transfers.show', $stockTransfer)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('stock-transfers.show', $stockTransfer)
            ->with('success', "Stock transfer {$stockTransfer->transfer_number} received into destination warehouse.");
    }

    public function cancel(Request $request, StockTransfer $stockTransfer, StockService $stockService): RedirectResponse
    {
        Gate::authorize('stocks.transfer');

        $businessId = $this->resolveBusinessId($request);
        if ((int) $stockTransfer->business_id !== $businessId) {
            abort(404);
        }

        $this->authorizeWarehouseAccess($request->user(), $businessId, (int) $stockTransfer->from_warehouse_id);

        try {
            DB::transaction(function () use ($request, $stockTransfer, $stockService, $businessId): void {
                $transfer = StockTransfer::query()
                    ->with('items')
                    ->lockForUpdate()
                    ->findOrFail($stockTransfer->id);

                if ($transfer->status === StockTransferStatus::RECEIVED) {
                    throw new \RuntimeException('Received transfers cannot be cancelled.');
                }

                if ($transfer->status === StockTransferStatus::CANCELLED) {
                    throw new \RuntimeException('This transfer is already cancelled.');
                }

                if ($transfer->status === StockTransferStatus::IN_TRANSIT) {
                    foreach ($transfer->items as $item) {
                        $stockService->addStock(
                            $businessId,
                            $transfer->from_warehouse_id,
                            $item->product_id,
                            (string) $item->quantity,
                            (string) $item->unit_cost,
                            StockMovementType::TRANSFER_IN,
                            StockTransfer::class,
                            $transfer->id,
                            "Transfer {$transfer->transfer_number} cancelled — stock returned",
                            $request->user()->id
                        );
                    }
                }

                $transfer->update(['status' => StockTransferStatus::CANCELLED]);
            });
        } catch (Throwable $e) {
            return redirect()
                ->route('stock-transfers.show', $stockTransfer)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('stock-transfers.show', $stockTransfer)
            ->with('success', "Stock transfer {$stockTransfer->transfer_number} cancelled.");
    }
}
