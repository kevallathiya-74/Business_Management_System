<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\StockMovementType;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StockController extends Controller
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
        $search = trim((string) $request->input('search', ''));
        $categoryId = $request->input('category_id', '');
        $stockStatus = (string) $request->input('status', '');

        $baseQuery = Stock::query()
            ->whereIn('stocks.warehouse_id', $filterWarehouseIds)
            ->join('products', 'products.id', '=', 'stocks.product_id')
            ->where('products.business_id', $businessId)
            ->whereNull('products.deleted_at');

        $summary = (clone $baseQuery)
            ->selectRaw('COUNT(DISTINCT stocks.product_id) as tracked_skus')
            ->selectRaw('COALESCE(SUM(stocks.quantity), 0) as total_quantity')
            ->selectRaw('COALESCE(SUM(stocks.quantity * stocks.avg_cost), 0) as total_valuation')
            ->selectRaw('SUM(CASE WHEN stocks.quantity <= 0 THEN 1 ELSE 0 END) as out_of_stock_rows')
            ->selectRaw('SUM(CASE WHEN stocks.quantity > 0 AND products.reorder_level > 0 AND stocks.quantity <= products.reorder_level THEN 1 ELSE 0 END) as low_stock_rows')
            ->first();

        $stocks = Stock::query()
            ->select('stocks.*')
            ->with(['warehouse.branch', 'product.category', 'product.unit'])
            ->whereIn('stocks.warehouse_id', $filterWarehouseIds)
            ->whereHas('product', function ($q) use ($businessId, $search, $categoryId): void {
                $q->where('business_id', $businessId);

                if ($search !== '') {
                    $q->where(function ($sq) use ($search): void {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%")
                            ->orWhere('barcode', 'like', "%{$search}%");
                    });
                }

                if ($categoryId !== '') {
                    $q->where('category_id', $categoryId);
                }
            })
            ->when($stockStatus === 'out_of_stock', fn ($q) => $q->where('stocks.quantity', '<=', 0))
            ->when($stockStatus === 'low_stock', function ($q): void {
                $q->where('stocks.quantity', '>', 0)
                    ->whereHas('product', fn ($pq) => $pq->where('reorder_level', '>', 0)->whereColumn('stocks.quantity', '<=', 'products.reorder_level'));
            })
            ->when($stockStatus === 'in_stock', fn ($q) => $q->where('stocks.quantity', '>', 0))
            ->orderByDesc('stocks.updated_at')
            ->paginate(20)
            ->withQueryString();

        $categories = Category::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.stocks.index', compact(
            'stocks',
            'warehouses',
            'categories',
            'summary',
            'selectedWarehouseId',
            'search',
            'categoryId',
            'stockStatus'
        ));
    }

    public function movements(Request $request): View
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
        $search = trim((string) $request->input('search', ''));
        $movementType = (string) $request->input('movement_type', '');
        $dateFrom = (string) $request->input('date_from', '');
        $dateTo = (string) $request->input('date_to', '');

        $movements = StockMovement::query()
            ->with(['warehouse.branch', 'product.unit', 'creator'])
            ->where('business_id', $businessId)
            ->whereIn('warehouse_id', $filterWarehouseIds)
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('product', function ($pq) use ($search): void {
                    $pq->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                });
            })
            ->when($movementType !== '', fn ($q) => $q->where('movement_type', $movementType))
            ->when($dateFrom !== '', fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo !== '', fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $movementTypes = StockMovementType::cases();

        return view('inventory.movements.index', compact(
            'movements',
            'warehouses',
            'movementTypes',
            'selectedWarehouseId',
            'search',
            'movementType',
            'dateFrom',
            'dateTo'
        ));
    }

    public function lowStock(Request $request): View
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

        $stocks = Stock::query()
            ->select('stocks.*')
            ->with(['warehouse.branch', 'product.category', 'product.unit'])
            ->join('products', 'products.id', '=', 'stocks.product_id')
            ->where('products.business_id', $businessId)
            ->where('products.is_active', true)
            ->where('products.track_inventory', true)
            ->where('products.reorder_level', '>', 0)
            ->whereNull('products.deleted_at')
            ->whereIn('stocks.warehouse_id', $filterWarehouseIds)
            ->where('stocks.quantity', '>', 0)
            ->whereColumn('stocks.quantity', '<=', 'products.reorder_level')
            ->orderByRaw('(products.reorder_level - stocks.quantity) DESC')
            ->paginate(20)
            ->withQueryString();

        return view('inventory.stocks.low-stock', compact('stocks', 'warehouses', 'selectedWarehouseId'));
    }

    public function outOfStock(Request $request): View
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

        // Products with zero/negative stock or no stock record in the selected warehouse(s)
        $products = Product::query()
            ->with(['category', 'unit'])
            ->withSum(['stocks as accessible_stock' => function ($q) use ($filterWarehouseIds): void {
                $q->whereIn('warehouse_id', $filterWarehouseIds);
            }], 'quantity')
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->where('track_inventory', true)
            ->where(function ($q) use ($filterWarehouseIds): void {
                $q->whereDoesntHave('stocks', fn ($sq) => $sq->whereIn('warehouse_id', $filterWarehouseIds))
                    ->orWhereHas('stocks', fn ($sq) => $sq->whereIn('warehouse_id', $filterWarehouseIds)->where('quantity', '<=', 0));
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('inventory.stocks.out-of-stock', compact('products', 'warehouses', 'selectedWarehouseId'));
    }

    public function valuation(Request $request): View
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
        $categoryId = $request->input('category_id', '');

        $warehouseSummary = DB::table('stocks')
            ->join('warehouses', 'warehouses.id', '=', 'stocks.warehouse_id')
            ->join('branches', 'branches.id', '=', 'warehouses.branch_id')
            ->join('products', 'products.id', '=', 'stocks.product_id')
            ->where('products.business_id', $businessId)
            ->whereNull('products.deleted_at')
            ->whereIn('stocks.warehouse_id', $filterWarehouseIds)
            ->when($categoryId !== '', fn ($q) => $q->where('products.category_id', $categoryId))
            ->groupBy('warehouses.id', 'warehouses.name', 'warehouses.code', 'branches.name')
            ->selectRaw('warehouses.id, warehouses.name as warehouse_name, warehouses.code as warehouse_code, branches.name as branch_name')
            ->selectRaw('COUNT(DISTINCT stocks.product_id) as sku_count')
            ->selectRaw('COALESCE(SUM(stocks.quantity), 0) as total_qty')
            ->selectRaw('COALESCE(SUM(stocks.quantity * stocks.avg_cost), 0) as total_value')
            ->orderByDesc('total_value')
            ->get();

        $stocks = Stock::query()
            ->select('stocks.*')
            ->selectRaw('(stocks.quantity * stocks.avg_cost) as stock_value')
            ->with(['warehouse', 'product.category', 'product.unit'])
            ->whereIn('stocks.warehouse_id', $filterWarehouseIds)
            ->where('stocks.quantity', '>', 0)
            ->whereHas('product', function ($q) use ($businessId, $categoryId): void {
                $q->where('business_id', $businessId);
                if ($categoryId !== '') {
                    $q->where('category_id', $categoryId);
                }
            })
            ->orderByDesc('stock_value')
            ->paginate(25)
            ->withQueryString();

        $grandTotalValue = $warehouseSummary->sum('total_value');
        $grandTotalQty = $warehouseSummary->sum('total_qty');

        $categories = Category::query()
            ->where('business_id', $businessId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('inventory.stocks.valuation', compact(
            'stocks',
            'warehouses',
            'warehouseSummary',
            'categories',
            'selectedWarehouseId',
            'categoryId',
            'grandTotalValue',
            'grandTotalQty'
        ));
    }
}
