<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Enums\ExpenseStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->role?->slug === 'admin';

        $accessibleBranches = $isAdmin
            ? Branch::where('is_active', true)->orderByDesc('is_head_office')->orderBy('name')->get()
            : $user->branches()->where('branches.is_active', true)->orderBy('name')->get();

        $accessibleBranchIds = $accessibleBranches->pluck('id')->all();

        $selectedBranchId = $request->integer('branch_id') ?: null;
        if ($selectedBranchId && ! in_array($selectedBranchId, $accessibleBranchIds, true)) {
            abort(403, 'You do not have access to the selected branch.');
        }

        $activeBranchIds = $selectedBranchId ? [$selectedBranchId] : $accessibleBranchIds;

        $accessibleWarehouses = Warehouse::whereIn('branch_id', $activeBranchIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $accessibleWarehouseIds = $accessibleWarehouses->pluck('id')->all();

        $selectedWarehouseId = $request->integer('warehouse_id') ?: null;
        if ($selectedWarehouseId && ! in_array($selectedWarehouseId, $accessibleWarehouseIds, true)) {
            abort(403, 'You do not have access to the selected warehouse.');
        }

        $activeWarehouseIds = $selectedWarehouseId ? [$selectedWarehouseId] : $accessibleWarehouseIds;

        $period = $request->string('period', '30d')->toString();
        $startDate = match ($period) {
            'today' => Carbon::today(),
            '7d' => Carbon::today()->subDays(6),
            '30d' => Carbon::today()->subDays(29),
            '90d' => Carbon::today()->subDays(89),
            'fy' => $this->fiscalYearStart(),
            'all' => null,
            default => Carbon::today()->subDays(29),
        };
        if (! in_array($period, ['today', '7d', '30d', '90d', 'fy', 'all'], true)) {
            $period = '30d';
        }

        // Core KPIs (real MariaDB queries)
        $salesQuery = SalesInvoice::query()
            ->whereIn('branch_id', $activeBranchIds ?: [0])
            ->when($selectedWarehouseId, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->when($startDate, fn ($q) => $q->whereDate('invoice_date', '>=', $startDate));

        $salesTotal = (float) (clone $salesQuery)->sum('total_amount');
        $salesCount = (int) (clone $salesQuery)->count();

        $purchaseQuery = PurchaseInvoice::query()
            ->whereIn('branch_id', $activeBranchIds ?: [0])
            ->when($selectedWarehouseId, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->when($startDate, fn ($q) => $q->whereDate('invoice_date', '>=', $startDate));

        $purchaseTotal = (float) (clone $purchaseQuery)->sum('total_amount');
        $purchaseCount = (int) (clone $purchaseQuery)->count();

        $expenseTotal = (float) Expense::query()
            ->whereIn('branch_id', $activeBranchIds ?: [0])
            ->where('status', ExpenseStatus::RECORDED->value)
            ->when($startDate, fn ($q) => $q->whereDate('expense_date', '>=', $startDate))
            ->sum('total_amount');

        $customerCount = Customer::where('is_active', true)->count();
        $supplierCount = Supplier::where('is_active', true)->count();
        $productCount = Product::where('is_active', true)->count();

        $currentStockQty = (float) Stock::query()
            ->whereIn('warehouse_id', $activeWarehouseIds ?: [0])
            ->sum('quantity');

        // Low-stock & out-of-stock products
        $stockSubquery = DB::table('stocks')
            ->select('product_id', DB::raw('SUM(quantity) as total_qty'))
            ->whereIn('warehouse_id', $activeWarehouseIds ?: [0])
            ->groupBy('product_id');

        $stockStatusBase = Product::query()
            ->leftJoinSub($stockSubquery, 'wh_stocks', fn ($join) => $join->on('products.id', '=', 'wh_stocks.product_id'))
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->where('products.is_active', true)
            ->where('products.track_inventory', true)
            ->whereNull('products.deleted_at')
            ->select([
                'products.id',
                'products.sku',
                'products.name',
                'products.reorder_level',
                'units.short_name as unit_short_name',
                DB::raw('COALESCE(wh_stocks.total_qty, 0) as current_qty'),
            ]);

        $outOfStockCount = (clone $stockStatusBase)
            ->whereRaw('COALESCE(wh_stocks.total_qty, 0) <= 0')
            ->count();

        $lowStockCount = (clone $stockStatusBase)
            ->whereRaw('COALESCE(wh_stocks.total_qty, 0) > 0')
            ->whereRaw('COALESCE(wh_stocks.total_qty, 0) <= products.reorder_level')
            ->count();

        $stockAlerts = (clone $stockStatusBase)
            ->whereRaw('COALESCE(wh_stocks.total_qty, 0) <= products.reorder_level')
            ->orderByRaw('COALESCE(wh_stocks.total_qty, 0) ASC')
            ->limit(10)
            ->get();

        // Sales / Purchase / Expense trends
        $dateFormat = in_array($period, ['fy', 'all', '90d'], true) ? '%Y-%m' : '%Y-%m-%d';
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $bucketExpr = fn (string $col): string => $isSqlite
            ? "strftime('{$dateFormat}', {$col})"
            : "DATE_FORMAT({$col}, '{$dateFormat}')";

        $salesTrend = DB::table('sales_invoices')
            ->selectRaw("{$bucketExpr('invoice_date')} as bucket, SUM(total_amount) as total")
            ->whereNull('deleted_at')
            ->whereIn('branch_id', $activeBranchIds ?: [0])
            ->when($selectedWarehouseId, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->when($startDate, fn ($q) => $q->whereDate('invoice_date', '>=', $startDate))
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $purchaseTrend = DB::table('purchase_invoices')
            ->selectRaw("{$bucketExpr('invoice_date')} as bucket, SUM(total_amount) as total")
            ->whereNull('deleted_at')
            ->whereIn('branch_id', $activeBranchIds ?: [0])
            ->when($selectedWarehouseId, fn ($q) => $q->where('warehouse_id', $selectedWarehouseId))
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->when($startDate, fn ($q) => $q->whereDate('invoice_date', '>=', $startDate))
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $expenseTrend = DB::table('expenses')
            ->selectRaw("{$bucketExpr('expense_date')} as bucket, SUM(total_amount) as total")
            ->whereNull('deleted_at')
            ->whereIn('branch_id', $activeBranchIds ?: [0])
            ->where('status', ExpenseStatus::RECORDED->value)
            ->when($startDate, fn ($q) => $q->whereDate('expense_date', '>=', $startDate))
            ->groupBy('bucket')
            ->pluck('total', 'bucket');

        $trendBuckets = collect()
            ->merge($salesTrend->keys())
            ->merge($purchaseTrend->keys())
            ->merge($expenseTrend->keys())
            ->unique()
            ->sort()
            ->values();

        $trends = $trendBuckets->map(fn (string $bucket) => [
            'label' => $bucket,
            'sales' => (float) ($salesTrend[$bucket] ?? 0),
            'purchases' => (float) ($purchaseTrend[$bucket] ?? 0),
            'expenses' => (float) ($expenseTrend[$bucket] ?? 0),
        ]);

        // Branch comparison
        $branchComparison = $accessibleBranches->map(function (Branch $branch) use ($startDate) {
            $branchSales = (float) SalesInvoice::where('branch_id', $branch->id)
                ->where('status', DocumentStatus::CONFIRMED->value)
                ->when($startDate, fn ($q) => $q->whereDate('invoice_date', '>=', $startDate))
                ->sum('total_amount');

            $branchPurchases = (float) PurchaseInvoice::where('branch_id', $branch->id)
                ->where('status', DocumentStatus::CONFIRMED->value)
                ->when($startDate, fn ($q) => $q->whereDate('invoice_date', '>=', $startDate))
                ->sum('total_amount');

            $branchExpenses = (float) Expense::where('branch_id', $branch->id)
                ->where('status', ExpenseStatus::RECORDED->value)
                ->when($startDate, fn ($q) => $q->whereDate('expense_date', '>=', $startDate))
                ->sum('total_amount');

            return [
                'name' => $branch->name,
                'code' => $branch->code,
                'sales' => $branchSales,
                'purchases' => $branchPurchases,
                'expenses' => $branchExpenses,
            ];
        });

        // Warehouse comparison
        $warehouseComparison = $accessibleWarehouses->map(function (Warehouse $warehouse) {
            $qty = (float) Stock::where('warehouse_id', $warehouse->id)->sum('quantity');
            $skuCount = (int) Stock::where('warehouse_id', $warehouse->id)->where('quantity', '>', 0)->count();

            return [
                'name' => $warehouse->name,
                'code' => $warehouse->code,
                'qty' => $qty,
                'sku_count' => $skuCount,
            ];
        });

        // Top products
        $topProducts = DB::table('sales_invoice_items')
            ->join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->join('products', 'sales_invoice_items.product_id', '=', 'products.id')
            ->whereNull('sales_invoices.deleted_at')
            ->whereIn('sales_invoices.branch_id', $activeBranchIds ?: [0])
            ->when($selectedWarehouseId, fn ($q) => $q->where('sales_invoices.warehouse_id', $selectedWarehouseId))
            ->where('sales_invoices.status', DocumentStatus::CONFIRMED->value)
            ->when($startDate, fn ($q) => $q->whereDate('sales_invoices.invoice_date', '>=', $startDate))
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->select([
                'products.name',
                'products.sku',
                DB::raw('SUM(sales_invoice_items.quantity) as total_qty'),
                DB::raw('SUM(sales_invoice_items.total_amount) as total_value'),
            ])
            ->orderByDesc('total_value')
            ->limit(5)
            ->get();

        // Top categories
        $topCategories = DB::table('sales_invoice_items')
            ->join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->join('products', 'sales_invoice_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereNull('sales_invoices.deleted_at')
            ->whereIn('sales_invoices.branch_id', $activeBranchIds ?: [0])
            ->when($selectedWarehouseId, fn ($q) => $q->where('sales_invoices.warehouse_id', $selectedWarehouseId))
            ->where('sales_invoices.status', DocumentStatus::CONFIRMED->value)
            ->when($startDate, fn ($q) => $q->whereDate('sales_invoices.invoice_date', '>=', $startDate))
            ->groupBy('categories.id', 'categories.name')
            ->select([
                DB::raw("COALESCE(categories.name, 'Uncategorized') as category_name"),
                DB::raw('SUM(sales_invoice_items.quantity) as total_qty'),
                DB::raw('SUM(sales_invoice_items.total_amount) as total_value'),
            ])
            ->orderByDesc('total_value')
            ->limit(5)
            ->get();

        return view('dashboard.index', [
            'period' => $period,
            'selectedBranchId' => $selectedBranchId,
            'selectedWarehouseId' => $selectedWarehouseId,
            'accessibleBranches' => $accessibleBranches,
            'accessibleWarehouses' => $accessibleWarehouses,
            'salesTotal' => $salesTotal,
            'salesCount' => $salesCount,
            'purchaseTotal' => $purchaseTotal,
            'purchaseCount' => $purchaseCount,
            'expenseTotal' => $expenseTotal,
            'customerCount' => $customerCount,
            'supplierCount' => $supplierCount,
            'productCount' => $productCount,
            'currentStockQty' => $currentStockQty,
            'outOfStockCount' => $outOfStockCount,
            'lowStockCount' => $lowStockCount,
            'stockAlerts' => $stockAlerts,
            'trends' => $trends,
            'branchComparison' => $branchComparison,
            'warehouseComparison' => $warehouseComparison,
            'topProducts' => $topProducts,
            'topCategories' => $topCategories,
        ]);
    }

    private function fiscalYearStart(): Carbon
    {
        $now = Carbon::today();
        $year = $now->month >= 4 ? $now->year : $now->year - 1;

        return Carbon::create($year, 4, 1);
    }
}
