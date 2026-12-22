<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\Exports\ExportService;
use App\Services\Purchase\ResolvesBranchAccess;
use App\Services\Reports\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    use ResolvesBranchAccess;

    public const REPORT_CATALOG = [
        'daily-sales' => ['title' => 'Daily Sales Report', 'group' => 'Sales', 'description' => 'Day-by-day confirmed sales invoices, taxable value, GST, and total amount.'],
        'monthly-sales' => ['title' => 'Monthly Sales Report', 'group' => 'Sales', 'description' => 'Month-by-month confirmed sales aggregation across accessible branches.'],
        'yearly-sales' => ['title' => 'Yearly Sales Report', 'group' => 'Sales', 'description' => 'Annual confirmed sales totals and tax summary.'],
        'product-sales' => ['title' => 'Product-wise Sales Report', 'group' => 'Sales', 'description' => 'Units sold, taxable revenue, GST, and total sales per product.'],
        'category-sales' => ['title' => 'Category-wise Sales Report', 'group' => 'Sales', 'description' => 'Sales performance aggregated by product category.'],
        'purchases' => ['title' => 'Purchase Report', 'group' => 'Purchases & Expenses', 'description' => 'Confirmed purchase invoices with supplier, branch, warehouse, and GST breakdown.'],
        'expenses' => ['title' => 'Expense Report', 'group' => 'Purchases & Expenses', 'description' => 'Recorded operating expenses by category and branch.'],
        'stock' => ['title' => 'Stock Report', 'group' => 'Inventory', 'description' => 'On-hand, reserved, and available quantities with reorder levels and WAC value.'],
        'inventory-valuation' => ['title' => 'Inventory Valuation Report', 'group' => 'Inventory', 'description' => 'Weighted Average Cost (WAC) valuation vs retail selling value.'],
        'gst' => ['title' => 'GST Summary & HSN Report', 'group' => 'Tax & Accounting', 'description' => 'Output vs Input CGST, SGST, IGST, Cess, net liability, and HSN-wise summary.'],
        'profit-loss' => ['title' => 'Accrual Profit & Loss', 'group' => 'Tax & Accounting', 'description' => 'Accrual-only P&L: net revenue (excl. GST), WAC COGS, and operating expenses.'],
        'branch-summary' => ['title' => 'Branch-wise Report', 'group' => 'Organization & Analytics', 'description' => 'Sales, purchases, expenses, and stock valuation compared across branches.'],
        'warehouse-summary' => ['title' => 'Warehouse-wise Report', 'group' => 'Organization & Analytics', 'description' => 'Stock quantities, WAC valuation, sales, and purchases per warehouse.'],
        'growth-analytics' => ['title' => 'Business Growth Analytics', 'group' => 'Organization & Analytics', 'description' => 'Month-over-month sales, purchase, and expense trends with MoM growth %.'],
        'customer-ledger' => ['title' => 'Customer Sales Ledger', 'group' => 'Parties', 'description' => 'Customer-wise confirmed sales, returns, and net sales volume (no balances).'],
        'supplier-ledger' => ['title' => 'Supplier Purchase Ledger', 'group' => 'Parties', 'description' => 'Supplier-wise confirmed purchases, returns, and net purchase volume (no balances).'],
    ];

    public function __construct(
        private readonly ReportService $reportService,
        private readonly ExportService $exportService,
    ) {}

    public function index(): View
    {
        return view('reports.index', [
            'catalog' => self::REPORT_CATALOG,
        ]);
    }

    public function show(Request $request, string $report): View|RedirectResponse
    {
        if ($report === 'gst') {
            return redirect()->route('reports.gst', $request->query());
        }

        if (! array_key_exists($report, self::REPORT_CATALOG)) {
            abort(404);
        }

        $context = $this->resolveFilterContext($request);
        $data = $this->fetchReportData($report, $context, true);

        return view('reports.show', [
            'reportKey' => $report,
            'reportMeta' => self::REPORT_CATALOG[$report],
            'data' => $data,
            'filters' => $context['filters'],
            'branches' => $context['branches'],
            'warehouses' => $context['warehouses'],
            'products' => Product::where('business_id', $context['businessId'])->where('is_active', true)->orderBy('name')->get(['id', 'name', 'sku']),
            'categories' => Category::where('business_id', $context['businessId'])->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function export(Request $request, string $report, string $format): Response
    {
        if (! array_key_exists($report, self::REPORT_CATALOG)) {
            abort(404);
        }

        $format = strtolower($format);
        if (! in_array($format, ['xlsx', 'csv', 'pdf'], true)) {
            abort(404);
        }

        $context = $this->resolveFilterContext($request);
        $data = $this->fetchReportData($report, $context, false);
        [$headings, $rows, $totalsRow] = $this->formatForExport($report, $data);

        $meta = $this->buildExportMeta(self::REPORT_CATALOG[$report]['title'], $context);
        if ($report === 'profit-loss') {
            $meta['note'] = $data['accounting_basis_note'] ?? '';
        }

        $filename = "bms_{$report}_" . now()->format('Ymd_His');

        return match ($format) {
            'xlsx' => $this->exportService->exportXlsx($filename, $headings, $rows, $totalsRow, $meta),
            'csv' => $this->exportService->exportCsv($filename, $headings, $rows, $totalsRow, $meta),
            'pdf' => $this->exportService->exportPdf($filename, $headings, $rows, $totalsRow, $meta, count($headings) > 6),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function resolveFilterContext(Request $request): array
    {
        $user = $request->user();
        $businessId = $this->resolveBusinessId($request);
        $branches = $this->accessibleBranches($user, $businessId);
        $accessibleBranchIds = $branches->pluck('id')->all();

        $selectedBranchId = $request->integer('branch_id') ?: null;
        if ($selectedBranchId !== null && ! in_array($selectedBranchId, $accessibleBranchIds, true)) {
            abort(403, 'You do not have access to the selected branch.');
        }

        $activeBranchIds = $selectedBranchId ? [$selectedBranchId] : $accessibleBranchIds;
        $warehouses = $this->accessibleWarehouses($user, $businessId, $selectedBranchId);
        $accessibleWarehouseIds = $warehouses->pluck('id')->all();

        $selectedWarehouseId = $request->integer('warehouse_id') ?: null;
        if ($selectedWarehouseId !== null && ! in_array($selectedWarehouseId, $accessibleWarehouseIds, true)) {
            abort(403, 'You do not have access to the selected warehouse.');
        }

        $filters = [
            'date_from' => $request->string('date_from')->toString() ?: null,
            'date_to' => $request->string('date_to')->toString() ?: null,
            'branch_id' => $selectedBranchId,
            'warehouse_id' => $selectedWarehouseId,
            'product_id' => $request->integer('product_id') ?: null,
            'category_id' => $request->integer('category_id') ?: null,
            'search' => trim($request->string('search')->toString()) ?: null,
            'sort_by' => $request->string('sort_by')->toString() ?: null,
            'sort_dir' => $request->string('sort_dir')->toString() ?: 'desc',
            'per_page' => $request->integer('per_page', 25),
        ];

        return [
            'businessId' => $businessId,
            'branches' => $branches,
            'warehouses' => $warehouses,
            'activeBranchIds' => $activeBranchIds,
            'filters' => $filters,
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function buildExportMeta(string $title, array $context): array
    {
        $filters = $context['filters'];
        $branchSummary = 'All Accessible Branches';
        if (! empty($filters['branch_id'])) {
            $branch = Branch::find($filters['branch_id']);
            $branchSummary = $branch ? "{$branch->name} ({$branch->code})" : 'Selected Branch';
        }

        $warehouseSummary = 'All Accessible Warehouses';
        if (! empty($filters['warehouse_id'])) {
            $wh = Warehouse::find($filters['warehouse_id']);
            $warehouseSummary = $wh ? "{$wh->name} ({$wh->code})" : 'Selected Warehouse';
        }

        $from = $filters['date_from'] ?: 'Beginning';
        $to = $filters['date_to'] ?: 'Today';

        return [
            'title' => $title,
            'date_range' => "{$from} to {$to}",
            'branch_summary' => $branchSummary,
            'warehouse_summary' => $warehouseSummary,
            'generated_at' => now()->format('d M Y, H:i:s'),
        ];
    }

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function fetchReportData(string $report, array $context, bool $paginate): array
    {
        $b = $context['businessId'];
        $br = $context['activeBranchIds'];
        $f = $context['filters'];

        return match ($report) {
            'daily-sales' => $this->reportService->dailySales($b, $br, $f, $paginate),
            'monthly-sales' => $this->reportService->monthlySales($b, $br, $f, $paginate),
            'yearly-sales' => $this->reportService->yearlySales($b, $br, $f, $paginate),
            'purchases' => $this->reportService->purchaseReport($b, $br, $f, $paginate),
            'stock' => $this->reportService->stockReport($b, $br, $f, $paginate),
            'inventory-valuation' => $this->reportService->inventoryValuation($b, $br, $f, $paginate),
            'profit-loss' => $this->reportService->profitLoss($b, $br, $f),
            'expenses' => $this->reportService->expenseReport($b, $br, $f, $paginate),
            'product-sales' => $this->reportService->productSales($b, $br, $f, $paginate),
            'category-sales' => $this->reportService->categorySales($b, $br, $f, $paginate),
            'branch-summary' => $this->reportService->branchSummary($b, $br, $f, $paginate),
            'warehouse-summary' => $this->reportService->warehouseSummary($b, $br, $f, $paginate),
            'growth-analytics' => $this->reportService->growthAnalytics($b, $br, $f),
            'customer-ledger' => $this->reportService->customerSalesLedger($b, $br, $f, $paginate),
            'supplier-ledger' => $this->reportService->supplierPurchaseLedger($b, $br, $f, $paginate),
            default => abort(404),
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>, 2: array<int, mixed>}
     */
    private function formatForExport(string $report, array $data): array
    {
        if ($report === 'profit-loss') {
            $headings = ['Line Item', 'Amount (INR)'];
            $rows = [
                ['Gross Confirmed Sales (Excl. GST)', number_format($data['gross_sales_excl_gst'], 2, '.', '')],
                ['Less: Sales Returns (Excl. GST)', number_format($data['sales_returns_excl_gst'], 2, '.', '')],
                ['Less: Standalone Credit Notes (Excl. GST)', number_format($data['credit_notes_excl_gst'], 2, '.', '')],
                ['Net Revenue (Excl. GST)', number_format($data['net_revenue'], 2, '.', '')],
                ['Less: Cost of Goods Sold (WAC)', number_format($data['net_cogs'], 2, '.', '')],
                ['Gross Profit', number_format($data['gross_profit'], 2, '.', '')],
                ['Total Operating Expenses (Excl. Tax)', number_format($data['total_operating_expenses'], 2, '.', '')],
            ];
            foreach ($data['expense_breakdown'] as $exp) {
                $rows[] = ['  Expense: ' . $exp['category_name'], number_format($exp['amount_excl_tax'], 2, '.', '')];
            }
            $totalsRow = ['Net Accrual Profit / (Loss)', number_format($data['net_profit'], 2, '.', '')];

            return [$headings, $rows, $totalsRow];
        }

        $rows = collect($data['rows']);
        $t = $data['totals'] ?? [];

        return match ($report) {
            'daily-sales', 'monthly-sales', 'yearly-sales' => [
                ['Period', 'Invoices', 'Subtotal', 'Discount', 'Taxable', 'GST', 'Total'],
                $rows->map(fn ($r) => [
                    $r->period_date ?? $r->period_month ?? $r->period_year,
                    (int) $r->invoice_count,
                    number_format((float) $r->subtotal, 2, '.', ''),
                    number_format((float) $r->discount_amount, 2, '.', ''),
                    number_format((float) $r->taxable_amount, 2, '.', ''),
                    number_format((float) $r->total_tax, 2, '.', ''),
                    number_format((float) $r->total_amount, 2, '.', ''),
                ])->all(),
                ['Total', $t['invoice_count'] ?? 0, number_format($t['subtotal'] ?? 0, 2, '.', ''), number_format($t['discount_amount'] ?? 0, 2, '.', ''), number_format($t['taxable_amount'] ?? 0, 2, '.', ''), number_format($t['total_tax'] ?? 0, 2, '.', ''), number_format($t['total_amount'] ?? 0, 2, '.', '')],
            ],
            'purchases' => [
                ['Invoice #', 'Supplier Inv #', 'Date', 'Supplier', 'Branch', 'Warehouse', 'Taxable', 'GST', 'Total'],
                $rows->map(fn ($r) => [$r->invoice_number, $r->supplier_invoice_number ?? '—', $r->invoice_date, $r->supplier_name, $r->branch_name, $r->warehouse_name, number_format((float) $r->taxable_amount, 2, '.', ''), number_format((float) $r->total_tax, 2, '.', ''), number_format((float) $r->total_amount, 2, '.', '')])->all(),
                ['Total', '', '', ($t['invoice_count'] ?? 0) . ' invoices', '', '', number_format($t['taxable_amount'] ?? 0, 2, '.', ''), number_format($t['total_tax'] ?? 0, 2, '.', ''), number_format($t['total_amount'] ?? 0, 2, '.', '')],
            ],
            'stock' => [
                ['SKU', 'Product', 'Category', 'Unit', 'Branch', 'Warehouse', 'On Hand', 'Reserved', 'Available', 'Reorder Level', 'WAC', 'Stock Value'],
                $rows->map(fn ($r) => [$r->sku, $r->product_name, $r->category_name, $r->unit_name, $r->branch_name, $r->warehouse_name, number_format((float) $r->quantity, 4, '.', ''), number_format((float) $r->reserved_quantity, 4, '.', ''), number_format((float) $r->available_quantity, 4, '.', ''), number_format((float) $r->reorder_level, 4, '.', ''), number_format((float) $r->avg_cost, 4, '.', ''), number_format((float) $r->stock_value, 2, '.', '')])->all(),
                ['Total', '', '', '', '', '', number_format($t['total_quantity'] ?? 0, 4, '.', ''), number_format($t['total_reserved'] ?? 0, 4, '.', ''), number_format($t['total_available'] ?? 0, 4, '.', ''), '', '', number_format($t['total_value'] ?? 0, 2, '.', '')],
            ],
            'inventory-valuation' => [
                ['SKU', 'Product', 'Category', 'Unit', 'Branch', 'Warehouse', 'Quantity', 'WAC', 'WAC Valuation', 'Selling Price', 'Retail Valuation', 'Potential Margin'],
                $rows->map(fn ($r) => [$r->sku, $r->product_name, $r->category_name, $r->unit_name, $r->branch_name, $r->warehouse_name, number_format((float) $r->quantity, 4, '.', ''), number_format((float) $r->avg_cost, 4, '.', ''), number_format((float) $r->wac_valuation, 2, '.', ''), number_format((float) $r->selling_price, 2, '.', ''), number_format((float) $r->retail_valuation, 2, '.', ''), number_format((float) $r->potential_margin, 2, '.', '')])->all(),
                ['Total', '', '', '', '', '', number_format($t['total_quantity'] ?? 0, 4, '.', ''), '', number_format($t['total_wac_valuation'] ?? 0, 2, '.', ''), '', number_format($t['total_retail_valuation'] ?? 0, 2, '.', ''), number_format($t['total_potential_margin'] ?? 0, 2, '.', '')],
            ],
            'expenses' => [
                ['Expense #', 'Date', 'Title', 'Category', 'Branch', 'Ref #', 'Amount (Excl. Tax)', 'Tax', 'Total'],
                $rows->map(fn ($r) => [$r->expense_number, $r->expense_date, $r->title, $r->category_name, $r->branch_name, $r->reference_number ?? '—', number_format((float) $r->amount, 2, '.', ''), number_format((float) $r->tax_amount, 2, '.', ''), number_format((float) $r->total_amount, 2, '.', '')])->all(),
                ['Total', '', '', ($t['expense_count'] ?? 0) . ' expenses', '', '', number_format($t['amount'] ?? 0, 2, '.', ''), number_format($t['tax_amount'] ?? 0, 2, '.', ''), number_format($t['total_amount'] ?? 0, 2, '.', '')],
            ],
            'product-sales' => [
                ['SKU', 'Product', 'Category', 'Unit', 'Qty Sold', 'Taxable', 'GST', 'Total'],
                $rows->map(fn ($r) => [$r->sku, $r->product_name, $r->category_name, $r->unit_name, number_format((float) $r->qty_sold, 4, '.', ''), number_format((float) $r->taxable_amount, 2, '.', ''), number_format((float) $r->total_tax, 2, '.', ''), number_format((float) $r->total_amount, 2, '.', '')])->all(),
                ['Total', '', '', '', number_format($t['qty_sold'] ?? 0, 4, '.', ''), number_format($t['taxable_amount'] ?? 0, 2, '.', ''), number_format($t['total_tax'] ?? 0, 2, '.', ''), number_format($t['total_amount'] ?? 0, 2, '.', '')],
            ],
            'category-sales' => [
                ['Category', 'Products', 'Qty Sold', 'Taxable', 'GST', 'Total'],
                $rows->map(fn ($r) => [$r->category_name, (int) $r->product_count, number_format((float) $r->qty_sold, 4, '.', ''), number_format((float) $r->taxable_amount, 2, '.', ''), number_format((float) $r->total_tax, 2, '.', ''), number_format((float) $r->total_amount, 2, '.', '')])->all(),
                ['Total', '', number_format($t['qty_sold'] ?? 0, 4, '.', ''), number_format($t['taxable_amount'] ?? 0, 2, '.', ''), number_format($t['total_tax'] ?? 0, 2, '.', ''), number_format($t['total_amount'] ?? 0, 2, '.', '')],
            ],
            'branch-summary' => [
                ['Code', 'Branch', 'Sales Count', 'Sales (Excl. GST)', 'Sales Total', 'Purchases Total', 'Expenses Total', 'Stock Value'],
                $rows->map(fn ($r) => [$r->code, $r->branch_name, (int) $r->sales_count, number_format((float) $r->sales_excl_gst, 2, '.', ''), number_format((float) $r->sales_total, 2, '.', ''), number_format((float) $r->purchase_total, 2, '.', ''), number_format((float) $r->expense_total, 2, '.', ''), number_format((float) $r->stock_value, 2, '.', '')])->all(),
                ['Total', '', '', '', number_format($t['sales_total'] ?? 0, 2, '.', ''), number_format($t['purchase_total'] ?? 0, 2, '.', ''), number_format($t['expense_total'] ?? 0, 2, '.', ''), number_format($t['stock_value'] ?? 0, 2, '.', '')],
            ],
            'warehouse-summary' => [
                ['Code', 'Warehouse', 'Branch', 'SKUs', 'Stock Qty', 'Stock Value', 'Sales Total', 'Purchases Total'],
                $rows->map(fn ($r) => [$r->code, $r->warehouse_name, $r->branch_name, (int) $r->sku_count, number_format((float) $r->stock_qty, 4, '.', ''), number_format((float) $r->stock_value, 2, '.', ''), number_format((float) $r->sales_total, 2, '.', ''), number_format((float) $r->purchase_total, 2, '.', '')])->all(),
                ['Total', '', '', '', number_format($t['stock_qty'] ?? 0, 4, '.', ''), number_format($t['stock_value'] ?? 0, 2, '.', ''), number_format($t['sales_total'] ?? 0, 2, '.', ''), number_format($t['purchase_total'] ?? 0, 2, '.', '')],
            ],
            'growth-analytics' => [
                ['Month', 'Sales (Excl. GST)', 'Sales Total', 'Purchases Total', 'Expenses Total', 'MoM Sales Growth %'],
                $rows->map(fn ($r) => [$r->period_month, number_format((float) $r->sales_excl_gst, 2, '.', ''), number_format((float) $r->sales_total, 2, '.', ''), number_format((float) $r->purchase_total, 2, '.', ''), number_format((float) $r->expense_total, 2, '.', ''), $r->mom_growth_pct !== null ? number_format((float) $r->mom_growth_pct, 2, '.', '') . '%' : '—'])->all(),
                ['Total', number_format($t['sales_excl_gst'] ?? 0, 2, '.', ''), number_format($t['sales_total'] ?? 0, 2, '.', ''), number_format($t['purchase_total'] ?? 0, 2, '.', ''), number_format($t['expense_total'] ?? 0, 2, '.', ''), '—'],
            ],
            'customer-ledger' => [
                ['Customer', 'GSTIN', 'Invoices', 'Returns', 'Taxable', 'GST', 'Gross Sales', 'Returns Total', 'Net Sales', 'Last Invoice'],
                $rows->map(fn ($r) => [$r->customer_name, $r->gstin, (int) $r->invoice_count, (int) $r->return_count, number_format((float) $r->taxable_amount, 2, '.', ''), number_format((float) $r->total_tax, 2, '.', ''), number_format((float) $r->gross_sales, 2, '.', ''), number_format((float) $r->returns_total, 2, '.', ''), number_format((float) $r->net_sales, 2, '.', ''), $r->last_invoice_date])->all(),
                ['Total', '', $t['invoice_count'] ?? 0, '', '', '', number_format($t['gross_sales'] ?? 0, 2, '.', ''), number_format($t['returns_total'] ?? 0, 2, '.', ''), number_format($t['net_sales'] ?? 0, 2, '.', ''), ''],
            ],
            'supplier-ledger' => [
                ['Supplier', 'GSTIN', 'Invoices', 'Returns', 'Taxable', 'GST', 'Gross Purchases', 'Returns Total', 'Net Purchases', 'Last Invoice'],
                $rows->map(fn ($r) => [$r->supplier_name, $r->gstin, (int) $r->invoice_count, (int) $r->return_count, number_format((float) $r->taxable_amount, 2, '.', ''), number_format((float) $r->total_tax, 2, '.', ''), number_format((float) $r->gross_purchases, 2, '.', ''), number_format((float) $r->returns_total, 2, '.', ''), number_format((float) $r->net_purchases, 2, '.', ''), $r->last_invoice_date])->all(),
                ['Total', '', $t['invoice_count'] ?? 0, '', '', '', number_format($t['gross_purchases'] ?? 0, 2, '.', ''), number_format($t['returns_total'] ?? 0, 2, '.', ''), number_format($t['net_purchases'] ?? 0, 2, '.', ''), ''],
            ],
            default => [[], [], []],
        };
    }
}
