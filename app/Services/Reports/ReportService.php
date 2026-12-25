<?php

namespace App\Services\Reports;

use App\Enums\DocumentStatus;
use App\Enums\ExpenseStatus;
use App\Services\Accounting\AccrualProfitLossService;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function __construct(
        private readonly AccrualProfitLossService $profitLossService,
    ) {}

    /**
     * 1. Daily Sales Report
     */
    public function dailySales(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $query = $this->salesBaseQuery($businessId, $branchIds, $filters)
            ->groupBy('sales_invoices.invoice_date')
            ->selectRaw('
                sales_invoices.invoice_date as period_date,
                COUNT(DISTINCT sales_invoices.id) as invoice_count,
                COALESCE(SUM(sales_invoices.subtotal), 0) as subtotal,
                COALESCE(SUM(sales_invoices.discount_amount), 0) as discount_amount,
                COALESCE(SUM(sales_invoices.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoices.total_tax), 0) as total_tax,
                COALESCE(SUM(sales_invoices.total_amount), 0) as total_amount
            ');

        $totals = $this->salesAggregateTotals($businessId, $branchIds, $filters);
        $sortMap = [
            'period_date' => 'period_date',
            'invoice_count' => 'invoice_count',
            'taxable_amount' => 'taxable_amount',
            'total_tax' => 'total_tax',
            'total_amount' => 'total_amount',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'period_date', 'desc', $paginate),
            'totals' => $totals,
        ];
    }

    /**
     * 2. Monthly Sales Report
     */
    public function monthlySales(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $monthExpr = $this->monthBucketExpr('sales_invoices.invoice_date');

        $query = $this->salesBaseQuery($businessId, $branchIds, $filters)
            ->groupByRaw($monthExpr)
            ->selectRaw("
                {$monthExpr} as period_month,
                COUNT(DISTINCT sales_invoices.id) as invoice_count,
                COALESCE(SUM(sales_invoices.subtotal), 0) as subtotal,
                COALESCE(SUM(sales_invoices.discount_amount), 0) as discount_amount,
                COALESCE(SUM(sales_invoices.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoices.total_tax), 0) as total_tax,
                COALESCE(SUM(sales_invoices.total_amount), 0) as total_amount
            ");

        $totals = $this->salesAggregateTotals($businessId, $branchIds, $filters);
        $sortMap = [
            'period_month' => 'period_month',
            'invoice_count' => 'invoice_count',
            'taxable_amount' => 'taxable_amount',
            'total_tax' => 'total_tax',
            'total_amount' => 'total_amount',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'period_month', 'desc', $paginate),
            'totals' => $totals,
        ];
    }

    /**
     * 3. Yearly Sales Report
     */
    public function yearlySales(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $yearExpr = $this->yearBucketExpr('sales_invoices.invoice_date');

        $query = $this->salesBaseQuery($businessId, $branchIds, $filters)
            ->groupByRaw($yearExpr)
            ->selectRaw("
                {$yearExpr} as period_year,
                COUNT(DISTINCT sales_invoices.id) as invoice_count,
                COALESCE(SUM(sales_invoices.subtotal), 0) as subtotal,
                COALESCE(SUM(sales_invoices.discount_amount), 0) as discount_amount,
                COALESCE(SUM(sales_invoices.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoices.total_tax), 0) as total_tax,
                COALESCE(SUM(sales_invoices.total_amount), 0) as total_amount
            ");

        $totals = $this->salesAggregateTotals($businessId, $branchIds, $filters);
        $sortMap = [
            'period_year' => 'period_year',
            'invoice_count' => 'invoice_count',
            'taxable_amount' => 'taxable_amount',
            'total_tax' => 'total_tax',
            'total_amount' => 'total_amount',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'period_year', 'desc', $paginate),
            'totals' => $totals,
        ];
    }

    /**
     * 4. Purchase Report
     */
    public function purchaseReport(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $safeBranches = $branchIds ?: [0];

        $query = DB::table('purchase_invoices')
            ->join('suppliers', 'purchase_invoices.supplier_id', '=', 'suppliers.id')
            ->join('branches', 'purchase_invoices.branch_id', '=', 'branches.id')
            ->join('warehouses', 'purchase_invoices.warehouse_id', '=', 'warehouses.id')
            ->where('purchase_invoices.business_id', $businessId)
            ->whereIn('purchase_invoices.branch_id', $safeBranches)
            ->where('purchase_invoices.status', DocumentStatus::CONFIRMED->value)
            ->whereNull('purchase_invoices.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('purchase_invoices.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('purchase_invoices.invoice_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('purchase_invoices.invoice_date', '<=', $filters['date_to']))
            ->when(! empty($filters['product_id']) || ! empty($filters['category_id']), function ($q) use ($filters) {
                $q->whereExists(function ($sub) use ($filters) {
                    $sub->selectRaw('1')
                        ->from('purchase_invoice_items')
                        ->join('products', 'purchase_invoice_items.product_id', '=', 'products.id')
                        ->whereColumn('purchase_invoice_items.purchase_invoice_id', 'purchase_invoices.id')
                        ->when(! empty($filters['product_id']), fn ($sq) => $sq->where('purchase_invoice_items.product_id', (int) $filters['product_id']))
                        ->when(! empty($filters['category_id']), fn ($sq) => $sq->where('products.category_id', (int) $filters['category_id']));
                });
            })
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq
                    ->where('purchase_invoices.invoice_number', 'like', $term)
                    ->orWhere('purchase_invoices.supplier_invoice_number', 'like', $term)
                    ->orWhere('suppliers.name', 'like', $term));
            })
            ->select([
                'purchase_invoices.id',
                'purchase_invoices.invoice_number',
                'purchase_invoices.supplier_invoice_number',
                'purchase_invoices.invoice_date',
                'suppliers.name as supplier_name',
                'branches.name as branch_name',
                'warehouses.name as warehouse_name',
                'purchase_invoices.taxable_amount',
                'purchase_invoices.cgst_amount',
                'purchase_invoices.sgst_amount',
                'purchase_invoices.igst_amount',
                'purchase_invoices.total_tax',
                'purchase_invoices.total_amount',
            ]);

        $totalsRow = $this->summarizeSubquery($query, '
                COUNT(*) as invoice_count,
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(total_tax), 0) as total_tax,
                COALESCE(SUM(total_amount), 0) as total_amount
            ');

        $sortMap = [
            'invoice_date' => 'purchase_invoices.invoice_date',
            'invoice_number' => 'purchase_invoices.invoice_number',
            'supplier_name' => 'suppliers.name',
            'taxable_amount' => 'purchase_invoices.taxable_amount',
            'total_tax' => 'purchase_invoices.total_tax',
            'total_amount' => 'purchase_invoices.total_amount',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'invoice_date', 'desc', $paginate),
            'totals' => [
                'invoice_count' => (int) ($totalsRow->invoice_count ?? 0),
                'taxable_amount' => round((float) ($totalsRow->taxable_amount ?? 0), 2),
                'total_tax' => round((float) ($totalsRow->total_tax ?? 0), 2),
                'total_amount' => round((float) ($totalsRow->total_amount ?? 0), 2),
            ],
        ];
    }

    /**
     * 5. Stock Report (on-hand, reserved, available, reorder status)
     */
    public function stockReport(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $query = $this->stockBaseQuery($businessId, $branchIds, $filters)
            ->selectRaw('
                stocks.id,
                products.sku,
                products.name as product_name,
                COALESCE(categories.name, "Uncategorized") as category_name,
                units.short_name as unit_name,
                branches.name as branch_name,
                warehouses.name as warehouse_name,
                stocks.quantity,
                stocks.reserved_quantity,
                (stocks.quantity - stocks.reserved_quantity) as available_quantity,
                products.reorder_level,
                stocks.avg_cost,
                (stocks.quantity * stocks.avg_cost) as stock_value
            ');

        $totalsRow = $this->summarizeSubquery($query, '
                COUNT(*) as row_count,
                COALESCE(SUM(quantity), 0) as total_quantity,
                COALESCE(SUM(reserved_quantity), 0) as total_reserved,
                COALESCE(SUM(available_quantity), 0) as total_available,
                COALESCE(SUM(stock_value), 0) as total_value
            ');

        $sortMap = [
            'sku' => 'products.sku',
            'product_name' => 'products.name',
            'warehouse_name' => 'warehouses.name',
            'quantity' => 'stocks.quantity',
            'available_quantity' => 'available_quantity',
            'stock_value' => 'stock_value',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'product_name', 'asc', $paginate),
            'totals' => [
                'row_count' => (int) ($totalsRow->row_count ?? 0),
                'total_quantity' => round((float) ($totalsRow->total_quantity ?? 0), 4),
                'total_reserved' => round((float) ($totalsRow->total_reserved ?? 0), 4),
                'total_available' => round((float) ($totalsRow->total_available ?? 0), 4),
                'total_value' => round((float) ($totalsRow->total_value ?? 0), 2),
            ],
        ];
    }

    /**
     * 6. Inventory Valuation Report (WAC vs Retail Value)
     */
    public function inventoryValuation(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $query = $this->stockBaseQuery($businessId, $branchIds, $filters)
            ->selectRaw('
                stocks.id,
                products.sku,
                products.name as product_name,
                COALESCE(categories.name, "Uncategorized") as category_name,
                units.short_name as unit_name,
                branches.name as branch_name,
                warehouses.name as warehouse_name,
                stocks.quantity,
                stocks.avg_cost,
                (stocks.quantity * stocks.avg_cost) as wac_valuation,
                products.selling_price,
                (stocks.quantity * products.selling_price) as retail_valuation,
                ((stocks.quantity * products.selling_price) - (stocks.quantity * stocks.avg_cost)) as potential_margin
            ');

        $totalsRow = $this->summarizeSubquery($query, '
                COALESCE(SUM(quantity), 0) as total_quantity,
                COALESCE(SUM(wac_valuation), 0) as total_wac_valuation,
                COALESCE(SUM(retail_valuation), 0) as total_retail_valuation,
                COALESCE(SUM(potential_margin), 0) as total_potential_margin
            ');

        $sortMap = [
            'sku' => 'products.sku',
            'product_name' => 'products.name',
            'quantity' => 'stocks.quantity',
            'avg_cost' => 'stocks.avg_cost',
            'wac_valuation' => 'wac_valuation',
            'retail_valuation' => 'retail_valuation',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'wac_valuation', 'desc', $paginate),
            'totals' => [
                'total_quantity' => round((float) ($totalsRow->total_quantity ?? 0), 4),
                'total_wac_valuation' => round((float) ($totalsRow->total_wac_valuation ?? 0), 2),
                'total_retail_valuation' => round((float) ($totalsRow->total_retail_valuation ?? 0), 2),
                'total_potential_margin' => round((float) ($totalsRow->total_potential_margin ?? 0), 2),
            ],
        ];
    }

    /**
     * 7. GST Report (CGST/SGST/IGST + HSN summary, branch-wise & date-wise)
     */
    public function gstReport(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $safeBranches = $branchIds ?: [0];

        // Output GST (Confirmed Sales Invoices)
        $outputInvoices = DB::table('sales_invoices')
            ->join('branches', 'sales_invoices.branch_id', '=', 'branches.id')
            ->where('sales_invoices.business_id', $businessId)
            ->whereIn('sales_invoices.branch_id', $safeBranches)
            ->where('sales_invoices.status', DocumentStatus::CONFIRMED->value)
            ->whereNull('sales_invoices.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('sales_invoices.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '<=', $filters['date_to']));

        $outputTotals = (clone $outputInvoices)->selectRaw('
            COALESCE(SUM(sales_invoices.taxable_amount), 0) as taxable_amount,
            COALESCE(SUM(sales_invoices.cgst_amount), 0) as cgst_amount,
            COALESCE(SUM(sales_invoices.sgst_amount), 0) as sgst_amount,
            COALESCE(SUM(sales_invoices.igst_amount), 0) as igst_amount,
            COALESCE(SUM(sales_invoices.cess_amount), 0) as cess_amount,
            COALESCE(SUM(sales_invoices.total_tax), 0) as total_tax
        ')->first();

        // Output GST reduction from Confirmed Sales Returns
        $returnTotals = DB::table('sales_returns')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('return_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('return_date', '<=', $filters['date_to']))
            ->selectRaw('
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(cgst_amount), 0) as cgst_amount,
                COALESCE(SUM(sgst_amount), 0) as sgst_amount,
                COALESCE(SUM(igst_amount), 0) as igst_amount,
                COALESCE(SUM(cess_amount), 0) as cess_amount,
                COALESCE(SUM(total_tax), 0) as total_tax
            ')->first();

        // Input GST (Confirmed Purchase Invoices minus Confirmed Purchase Returns)
        $inputTotals = DB::table('purchase_invoices')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('invoice_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('invoice_date', '<=', $filters['date_to']))
            ->selectRaw('
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(cgst_amount), 0) as cgst_amount,
                COALESCE(SUM(sgst_amount), 0) as sgst_amount,
                COALESCE(SUM(igst_amount), 0) as igst_amount,
                COALESCE(SUM(cess_amount), 0) as cess_amount,
                COALESCE(SUM(total_tax), 0) as total_tax
            ')->first();

        $purchaseReturnTotals = DB::table('purchase_returns')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('return_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('return_date', '<=', $filters['date_to']))
            ->selectRaw('
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(cgst_amount), 0) as cgst_amount,
                COALESCE(SUM(sgst_amount), 0) as sgst_amount,
                COALESCE(SUM(igst_amount), 0) as igst_amount,
                COALESCE(SUM(cess_amount), 0) as cess_amount,
                COALESCE(SUM(total_tax), 0) as total_tax
            ')->first();

        $netOutput = [
            'taxable_amount' => round((float) $outputTotals->taxable_amount - (float) $returnTotals->taxable_amount, 2),
            'cgst_amount' => round((float) $outputTotals->cgst_amount - (float) $returnTotals->cgst_amount, 2),
            'sgst_amount' => round((float) $outputTotals->sgst_amount - (float) $returnTotals->sgst_amount, 2),
            'igst_amount' => round((float) $outputTotals->igst_amount - (float) $returnTotals->igst_amount, 2),
            'cess_amount' => round((float) $outputTotals->cess_amount - (float) $returnTotals->cess_amount, 2),
            'total_tax' => round((float) $outputTotals->total_tax - (float) $returnTotals->total_tax, 2),
        ];

        $netInput = [
            'taxable_amount' => round((float) $inputTotals->taxable_amount - (float) $purchaseReturnTotals->taxable_amount, 2),
            'cgst_amount' => round((float) $inputTotals->cgst_amount - (float) $purchaseReturnTotals->cgst_amount, 2),
            'sgst_amount' => round((float) $inputTotals->sgst_amount - (float) $purchaseReturnTotals->sgst_amount, 2),
            'igst_amount' => round((float) $inputTotals->igst_amount - (float) $purchaseReturnTotals->igst_amount, 2),
            'cess_amount' => round((float) $inputTotals->cess_amount - (float) $purchaseReturnTotals->cess_amount, 2),
            'total_tax' => round((float) $inputTotals->total_tax - (float) $purchaseReturnTotals->total_tax, 2),
        ];

        // Branch-wise & Date-wise Output GST register
        $branchDateQuery = DB::table('sales_invoices')
            ->join('branches', 'sales_invoices.branch_id', '=', 'branches.id')
            ->where('sales_invoices.business_id', $businessId)
            ->whereIn('sales_invoices.branch_id', $safeBranches)
            ->where('sales_invoices.status', DocumentStatus::CONFIRMED->value)
            ->whereNull('sales_invoices.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('sales_invoices.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '<=', $filters['date_to']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq->where('branches.name', 'like', $term)->orWhere('branches.gstin', 'like', $term));
            })
            ->groupBy('sales_invoices.invoice_date', 'branches.id', 'branches.name', 'branches.gstin')
            ->selectRaw('
                sales_invoices.invoice_date as period_date,
                branches.name as branch_name,
                COALESCE(branches.gstin, "—") as branch_gstin,
                COUNT(*) as invoice_count,
                COALESCE(SUM(sales_invoices.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoices.cgst_amount), 0) as cgst_amount,
                COALESCE(SUM(sales_invoices.sgst_amount), 0) as sgst_amount,
                COALESCE(SUM(sales_invoices.igst_amount), 0) as igst_amount,
                COALESCE(SUM(sales_invoices.cess_amount), 0) as cess_amount,
                COALESCE(SUM(sales_invoices.total_tax), 0) as total_tax
            ');

        $sortMap = [
            'period_date' => 'period_date',
            'branch_name' => 'branch_name',
            'taxable_amount' => 'taxable_amount',
            'total_tax' => 'total_tax',
        ];

        // HSN-wise Summary (from confirmed sales_invoice_items)
        $hsnRows = DB::table('sales_invoice_items')
            ->join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->leftJoin('products', 'sales_invoice_items.product_id', '=', 'products.id')
            ->leftJoin('hsn_codes', 'products.hsn_code_id', '=', 'hsn_codes.id')
            ->where('sales_invoices.business_id', $businessId)
            ->whereIn('sales_invoices.branch_id', $safeBranches)
            ->where('sales_invoices.status', DocumentStatus::CONFIRMED->value)
            ->whereNull('sales_invoices.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('sales_invoices.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '<=', $filters['date_to']))
            ->when(! empty($filters['product_id']), fn ($q) => $q->where('sales_invoice_items.product_id', (int) $filters['product_id']))
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('products.category_id', (int) $filters['category_id']))
            ->groupBy('sales_invoice_items.hsn_code', 'hsn_codes.code')
            ->orderByDesc(DB::raw('SUM(sales_invoice_items.taxable_amount)'))
            ->selectRaw('
                COALESCE(NULLIF(sales_invoice_items.hsn_code, ""), hsn_codes.code, "UNASSIGNED") as hsn_code,
                MAX(COALESCE(hsn_codes.description, "—")) as hsn_description,
                COALESCE(SUM(sales_invoice_items.quantity), 0) as total_qty,
                COALESCE(SUM(sales_invoice_items.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoice_items.cgst_amount), 0) as cgst_amount,
                COALESCE(SUM(sales_invoice_items.sgst_amount), 0) as sgst_amount,
                COALESCE(SUM(sales_invoice_items.igst_amount), 0) as igst_amount,
                COALESCE(SUM(sales_invoice_items.cess_amount), 0) as cess_amount,
                COALESCE(SUM(sales_invoice_items.cgst_amount + sales_invoice_items.sgst_amount + sales_invoice_items.igst_amount + sales_invoice_items.cess_amount), 0) as total_tax,
                COALESCE(SUM(sales_invoice_items.total_amount), 0) as total_amount
            ')
            ->get();

        return [
            'output' => $netOutput,
            'input' => $netInput,
            'net_liability' => round($netOutput['total_tax'] - $netInput['total_tax'], 2),
            'rows' => $this->finalizeQuery($branchDateQuery, $filters, $sortMap, 'period_date', 'desc', $paginate),
            'hsn_rows' => $hsnRows,
        ];
    }

    /**
     * 8. Accrual Profit & Loss Statement
     */
    public function profitLoss(int $businessId, array $branchIds, array $filters): array
    {
        return $this->profitLossService->generate(
            businessId: $businessId,
            branchIds: $branchIds,
            warehouseId: ! empty($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null,
            dateFrom: $filters['date_from'] ?: null,
            dateTo: $filters['date_to'] ?: null,
        );
    }

    /**
     * 9. Expense Report
     */
    public function expenseReport(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $safeBranches = $branchIds ?: [0];

        $query = DB::table('expenses')
            ->join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->join('branches', 'expenses.branch_id', '=', 'branches.id')
            ->where('expenses.business_id', $businessId)
            ->whereIn('expenses.branch_id', $safeBranches)
            ->where('expenses.status', ExpenseStatus::RECORDED->value)
            ->whereNull('expenses.deleted_at')
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('expenses.expense_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('expenses.expense_date', '<=', $filters['date_to']))
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('expenses.expense_category_id', (int) $filters['category_id']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq
                    ->where('expenses.expense_number', 'like', $term)
                    ->orWhere('expenses.title', 'like', $term)
                    ->orWhere('expense_categories.name', 'like', $term));
            })
            ->select([
                'expenses.id',
                'expenses.expense_number',
                'expenses.expense_date',
                'expenses.title',
                'expense_categories.name as category_name',
                'branches.name as branch_name',
                'expenses.reference_number',
                'expenses.amount',
                'expenses.tax_amount',
                'expenses.total_amount',
            ]);

        $totalsRow = $this->summarizeSubquery($query, '
                COUNT(*) as expense_count,
                COALESCE(SUM(amount), 0) as amount,
                COALESCE(SUM(tax_amount), 0) as tax_amount,
                COALESCE(SUM(total_amount), 0) as total_amount
            ');

        $sortMap = [
            'expense_date' => 'expenses.expense_date',
            'expense_number' => 'expenses.expense_number',
            'category_name' => 'expense_categories.name',
            'amount' => 'expenses.amount',
            'total_amount' => 'expenses.total_amount',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'expense_date', 'desc', $paginate),
            'totals' => [
                'expense_count' => (int) ($totalsRow->expense_count ?? 0),
                'amount' => round((float) ($totalsRow->amount ?? 0), 2),
                'tax_amount' => round((float) ($totalsRow->tax_amount ?? 0), 2),
                'total_amount' => round((float) ($totalsRow->total_amount ?? 0), 2),
            ],
        ];
    }

    /**
     * 10. Product-wise Sales Report
     */
    public function productSales(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $query = $this->salesItemBaseQuery($businessId, $branchIds, $filters)
            ->groupBy('products.id', 'products.sku', 'products.name', 'categories.name', 'units.short_name')
            ->selectRaw('
                products.id as product_id,
                products.sku,
                products.name as product_name,
                COALESCE(categories.name, "Uncategorized") as category_name,
                units.short_name as unit_name,
                COALESCE(SUM(sales_invoice_items.quantity), 0) as qty_sold,
                COALESCE(SUM(sales_invoice_items.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoice_items.cgst_amount + sales_invoice_items.sgst_amount + sales_invoice_items.igst_amount + sales_invoice_items.cess_amount), 0) as total_tax,
                COALESCE(SUM(sales_invoice_items.total_amount), 0) as total_amount
            ');

        $totalsRow = $this->summarizeSubquery($query, '
                COALESCE(SUM(qty_sold), 0) as qty_sold,
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(total_tax), 0) as total_tax,
                COALESCE(SUM(total_amount), 0) as total_amount
            ');

        $sortMap = [
            'sku' => 'products.sku',
            'product_name' => 'products.name',
            'qty_sold' => 'qty_sold',
            'taxable_amount' => 'taxable_amount',
            'total_amount' => 'total_amount',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'total_amount', 'desc', $paginate),
            'totals' => [
                'qty_sold' => round((float) ($totalsRow->qty_sold ?? 0), 4),
                'taxable_amount' => round((float) ($totalsRow->taxable_amount ?? 0), 2),
                'total_tax' => round((float) ($totalsRow->total_tax ?? 0), 2),
                'total_amount' => round((float) ($totalsRow->total_amount ?? 0), 2),
            ],
        ];
    }

    /**
     * 11. Category-wise Sales Report
     */
    public function categorySales(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $query = $this->salesItemBaseQuery($businessId, $branchIds, $filters)
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw('
                COALESCE(categories.id, 0) as category_id,
                COALESCE(categories.name, "Uncategorized") as category_name,
                COUNT(DISTINCT products.id) as product_count,
                COALESCE(SUM(sales_invoice_items.quantity), 0) as qty_sold,
                COALESCE(SUM(sales_invoice_items.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoice_items.cgst_amount + sales_invoice_items.sgst_amount + sales_invoice_items.igst_amount + sales_invoice_items.cess_amount), 0) as total_tax,
                COALESCE(SUM(sales_invoice_items.total_amount), 0) as total_amount
            ');

        $totalsRow = $this->summarizeSubquery($query, '
                COALESCE(SUM(qty_sold), 0) as qty_sold,
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(total_tax), 0) as total_tax,
                COALESCE(SUM(total_amount), 0) as total_amount
            ');

        $sortMap = [
            'category_name' => 'category_name',
            'product_count' => 'product_count',
            'qty_sold' => 'qty_sold',
            'taxable_amount' => 'taxable_amount',
            'total_amount' => 'total_amount',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'total_amount', 'desc', $paginate),
            'totals' => [
                'qty_sold' => round((float) ($totalsRow->qty_sold ?? 0), 4),
                'taxable_amount' => round((float) ($totalsRow->taxable_amount ?? 0), 2),
                'total_tax' => round((float) ($totalsRow->total_tax ?? 0), 2),
                'total_amount' => round((float) ($totalsRow->total_amount ?? 0), 2),
            ],
        ];
    }

    /**
     * 12. Branch-wise Summary Report
     */
    public function branchSummary(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $safeBranches = $branchIds ?: [0];
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $salesSub = DB::table('sales_invoices')
            ->where('business_id', $businessId)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->groupBy('branch_id')
            ->selectRaw('branch_id, COUNT(*) as sales_count, COALESCE(SUM(taxable_amount), 0) as sales_excl_gst, COALESCE(SUM(total_amount), 0) as sales_total');

        $purchasesSub = DB::table('purchase_invoices')
            ->where('business_id', $businessId)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->groupBy('branch_id')
            ->selectRaw('branch_id, COUNT(*) as purchase_count, COALESCE(SUM(total_amount), 0) as purchase_total');

        $expensesSub = DB::table('expenses')
            ->where('business_id', $businessId)
            ->where('status', ExpenseStatus::RECORDED->value)
            ->whereNull('deleted_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $dateTo))
            ->groupBy('branch_id')
            ->selectRaw('branch_id, COALESCE(SUM(amount), 0) as expense_total');

        $stockSub = DB::table('stocks')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->groupBy('warehouses.branch_id')
            ->selectRaw('warehouses.branch_id, COALESCE(SUM(stocks.quantity * stocks.avg_cost), 0) as stock_value');

        $query = DB::table('branches')
            ->leftJoinSub($salesSub, 's', fn ($j) => $j->on('branches.id', '=', 's.branch_id'))
            ->leftJoinSub($purchasesSub, 'p', fn ($j) => $j->on('branches.id', '=', 'p.branch_id'))
            ->leftJoinSub($expensesSub, 'e', fn ($j) => $j->on('branches.id', '=', 'e.branch_id'))
            ->leftJoinSub($stockSub, 'st', fn ($j) => $j->on('branches.id', '=', 'st.branch_id'))
            ->where('branches.business_id', $businessId)
            ->whereIn('branches.id', $safeBranches)
            ->whereNull('branches.deleted_at')
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq->where('branches.name', 'like', $term)->orWhere('branches.code', 'like', $term));
            })
            ->selectRaw('
                branches.id,
                branches.code,
                branches.name as branch_name,
                COALESCE(s.sales_count, 0) as sales_count,
                COALESCE(s.sales_excl_gst, 0) as sales_excl_gst,
                COALESCE(s.sales_total, 0) as sales_total,
                COALESCE(p.purchase_count, 0) as purchase_count,
                COALESCE(p.purchase_total, 0) as purchase_total,
                COALESCE(e.expense_total, 0) as expense_total,
                COALESCE(st.stock_value, 0) as stock_value
            ');

        $rows = $this->finalizeQuery($query, $filters, [
            'branch_name' => 'branches.name',
            'sales_total' => 'sales_total',
            'purchase_total' => 'purchase_total',
            'expense_total' => 'expense_total',
            'stock_value' => 'stock_value',
        ], 'sales_total', 'desc', $paginate);

        $collection = $rows instanceof LengthAwarePaginator ? $rows->getCollection() : $rows;

        return [
            'rows' => $rows,
            'totals' => [
                'sales_total' => round((float) $collection->sum('sales_total'), 2),
                'purchase_total' => round((float) $collection->sum('purchase_total'), 2),
                'expense_total' => round((float) $collection->sum('expense_total'), 2),
                'stock_value' => round((float) $collection->sum('stock_value'), 2),
            ],
        ];
    }

    /**
     * 13. Warehouse-wise Summary Report
     */
    public function warehouseSummary(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $safeBranches = $branchIds ?: [0];
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;

        $stockSub = DB::table('stocks')
            ->groupBy('warehouse_id')
            ->selectRaw('
                warehouse_id,
                COUNT(DISTINCT product_id) as sku_count,
                COALESCE(SUM(quantity), 0) as stock_qty,
                COALESCE(SUM(quantity * avg_cost), 0) as stock_value
            ');

        $salesSub = DB::table('sales_invoices')
            ->where('business_id', $businessId)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->groupBy('warehouse_id')
            ->selectRaw('warehouse_id, COUNT(*) as sales_count, COALESCE(SUM(total_amount), 0) as sales_total');

        $purchasesSub = DB::table('purchase_invoices')
            ->where('business_id', $businessId)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->groupBy('warehouse_id')
            ->selectRaw('warehouse_id, COUNT(*) as purchase_count, COALESCE(SUM(total_amount), 0) as purchase_total');

        $query = DB::table('warehouses')
            ->join('branches', 'warehouses.branch_id', '=', 'branches.id')
            ->leftJoinSub($stockSub, 'st', fn ($j) => $j->on('warehouses.id', '=', 'st.warehouse_id'))
            ->leftJoinSub($salesSub, 's', fn ($j) => $j->on('warehouses.id', '=', 's.warehouse_id'))
            ->leftJoinSub($purchasesSub, 'p', fn ($j) => $j->on('warehouses.id', '=', 'p.warehouse_id'))
            ->where('warehouses.business_id', $businessId)
            ->whereIn('warehouses.branch_id', $safeBranches)
            ->whereNull('warehouses.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouses.id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq->where('warehouses.name', 'like', $term)->orWhere('warehouses.code', 'like', $term));
            })
            ->selectRaw('
                warehouses.id,
                warehouses.code,
                warehouses.name as warehouse_name,
                branches.name as branch_name,
                COALESCE(st.sku_count, 0) as sku_count,
                COALESCE(st.stock_qty, 0) as stock_qty,
                COALESCE(st.stock_value, 0) as stock_value,
                COALESCE(s.sales_count, 0) as sales_count,
                COALESCE(s.sales_total, 0) as sales_total,
                COALESCE(p.purchase_count, 0) as purchase_count,
                COALESCE(p.purchase_total, 0) as purchase_total
            ');

        $rows = $this->finalizeQuery($query, $filters, [
            'warehouse_name' => 'warehouses.name',
            'stock_qty' => 'stock_qty',
            'stock_value' => 'stock_value',
            'sales_total' => 'sales_total',
            'purchase_total' => 'purchase_total',
        ], 'stock_value', 'desc', $paginate);

        $collection = $rows instanceof LengthAwarePaginator ? $rows->getCollection() : $rows;

        return [
            'rows' => $rows,
            'totals' => [
                'stock_qty' => round((float) $collection->sum('stock_qty'), 4),
                'stock_value' => round((float) $collection->sum('stock_value'), 2),
                'sales_total' => round((float) $collection->sum('sales_total'), 2),
                'purchase_total' => round((float) $collection->sum('purchase_total'), 2),
            ],
        ];
    }

    /**
     * 14. Business Growth Analytics (Month-over-Month Sales, Purchases, Expenses)
     */
    public function growthAnalytics(int $businessId, array $branchIds, array $filters): array
    {
        $safeBranches = $branchIds ?: [0];
        $dateFrom = $filters['date_from'] ?: Carbon::today()->subMonths(11)->startOfMonth()->toDateString();
        $dateTo = $filters['date_to'] ?: Carbon::today()->toDateString();
        $warehouseId = ! empty($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null;

        $salesMonthExpr = $this->monthBucketExpr('invoice_date');
        $expenseMonthExpr = $this->monthBucketExpr('expense_date');

        $salesByMonth = DB::table('sales_invoices')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->groupByRaw($salesMonthExpr)
            ->selectRaw("{$salesMonthExpr} as ym, COALESCE(SUM(taxable_amount), 0) as sales_excl_gst, COALESCE(SUM(total_amount), 0) as sales_total")
            ->get()
            ->keyBy('ym');

        $purchasesByMonth = DB::table('purchase_invoices')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->whereDate('invoice_date', '>=', $dateFrom)
            ->whereDate('invoice_date', '<=', $dateTo)
            ->groupByRaw($salesMonthExpr)
            ->selectRaw("{$salesMonthExpr} as ym, COALESCE(SUM(total_amount), 0) as purchase_total")
            ->get()
            ->keyBy('ym');

        $expensesByMonth = DB::table('expenses')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', ExpenseStatus::RECORDED->value)
            ->whereNull('deleted_at')
            ->whereDate('expense_date', '>=', $dateFrom)
            ->whereDate('expense_date', '<=', $dateTo)
            ->groupByRaw($expenseMonthExpr)
            ->selectRaw("{$expenseMonthExpr} as ym, COALESCE(SUM(amount), 0) as expense_total")
            ->get()
            ->keyBy('ym');

        $months = collect()
            ->merge($salesByMonth->keys())
            ->merge($purchasesByMonth->keys())
            ->merge($expensesByMonth->keys())
            ->unique()
            ->sort()
            ->values();

        $rows = [];
        $prevSales = null;

        foreach ($months as $ym) {
            $salesExclGst = round((float) ($salesByMonth[$ym]->sales_excl_gst ?? 0), 2);
            $salesTotal = round((float) ($salesByMonth[$ym]->sales_total ?? 0), 2);
            $purchaseTotal = round((float) ($purchasesByMonth[$ym]->purchase_total ?? 0), 2);
            $expenseTotal = round((float) ($expensesByMonth[$ym]->expense_total ?? 0), 2);

            $momGrowthPct = null;
            if ($prevSales !== null && $prevSales > 0) {
                $momGrowthPct = round((($salesTotal - $prevSales) / $prevSales) * 100, 2);
            }

            $rows[] = (object) [
                'period_month' => $ym,
                'sales_excl_gst' => $salesExclGst,
                'sales_total' => $salesTotal,
                'purchase_total' => $purchaseTotal,
                'expense_total' => $expenseTotal,
                'mom_growth_pct' => $momGrowthPct,
            ];

            $prevSales = $salesTotal;
        }

        return [
            'rows' => collect($rows),
            'totals' => [
                'sales_excl_gst' => round(array_sum(array_column($rows, 'sales_excl_gst')), 2),
                'sales_total' => round(array_sum(array_column($rows, 'sales_total')), 2),
                'purchase_total' => round(array_sum(array_column($rows, 'purchase_total')), 2),
                'expense_total' => round(array_sum(array_column($rows, 'expense_total')), 2),
            ],
        ];
    }

    /**
     * 15. Customer Sales Ledger (No outstanding balance / payment / due info)
     */
    public function customerSalesLedger(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $safeBranches = $branchIds ?: [0];
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $warehouseId = ! empty($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null;

        $salesSub = DB::table('sales_invoices')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->groupBy('customer_id')
            ->selectRaw('
                customer_id,
                COUNT(*) as invoice_count,
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(total_tax), 0) as total_tax,
                COALESCE(SUM(total_amount), 0) as gross_sales,
                MAX(invoice_date) as last_invoice_date
            ');

        $returnsSub = DB::table('sales_returns')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($dateFrom, fn ($q) => $q->whereDate('return_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('return_date', '<=', $dateTo))
            ->groupBy('customer_id')
            ->selectRaw('customer_id, COUNT(*) as return_count, COALESCE(SUM(total_amount), 0) as returns_total');

        $query = DB::table('customers')
            ->joinSub($salesSub, 's', fn ($j) => $j->on('customers.id', '=', 's.customer_id'))
            ->leftJoinSub($returnsSub, 'r', fn ($j) => $j->on('customers.id', '=', 'r.customer_id'))
            ->where('customers.business_id', $businessId)
            ->whereNull('customers.deleted_at')
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq
                    ->where('customers.name', 'like', $term)
                    ->orWhere('customers.company_name', 'like', $term)
                    ->orWhere('customers.gstin', 'like', $term));
            })
            ->selectRaw('
                customers.id,
                customers.name as customer_name,
                COALESCE(customers.gstin, "Unregistered") as gstin,
                s.invoice_count,
                COALESCE(r.return_count, 0) as return_count,
                s.taxable_amount,
                s.total_tax,
                s.gross_sales,
                COALESCE(r.returns_total, 0) as returns_total,
                (s.gross_sales - COALESCE(r.returns_total, 0)) as net_sales,
                s.last_invoice_date
            ');

        $totalsRow = $this->summarizeSubquery($query, '
                COALESCE(SUM(invoice_count), 0) as invoice_count,
                COALESCE(SUM(gross_sales), 0) as gross_sales,
                COALESCE(SUM(returns_total), 0) as returns_total,
                COALESCE(SUM(net_sales), 0) as net_sales
            ');

        $sortMap = [
            'customer_name' => 'customers.name',
            'invoice_count' => 's.invoice_count',
            'gross_sales' => 's.gross_sales',
            'net_sales' => 'net_sales',
            'last_invoice_date' => 's.last_invoice_date',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'net_sales', 'desc', $paginate),
            'totals' => [
                'invoice_count' => (int) ($totalsRow->invoice_count ?? 0),
                'gross_sales' => round((float) ($totalsRow->gross_sales ?? 0), 2),
                'returns_total' => round((float) ($totalsRow->returns_total ?? 0), 2),
                'net_sales' => round((float) ($totalsRow->net_sales ?? 0), 2),
            ],
        ];
    }

    /**
     * 16. Supplier Purchase Ledger (No outstanding balance / payment / due info)
     */
    public function supplierPurchaseLedger(int $businessId, array $branchIds, array $filters, bool $paginate = true): array
    {
        $safeBranches = $branchIds ?: [0];
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $warehouseId = ! empty($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null;

        $purchasesSub = DB::table('purchase_invoices')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->groupBy('supplier_id')
            ->selectRaw('
                supplier_id,
                COUNT(*) as invoice_count,
                COALESCE(SUM(taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(total_tax), 0) as total_tax,
                COALESCE(SUM(total_amount), 0) as gross_purchases,
                MAX(invoice_date) as last_invoice_date
            ');

        $returnsSub = DB::table('purchase_returns')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranches)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($dateFrom, fn ($q) => $q->whereDate('return_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('return_date', '<=', $dateTo))
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, COUNT(*) as return_count, COALESCE(SUM(total_amount), 0) as returns_total');

        $query = DB::table('suppliers')
            ->joinSub($purchasesSub, 'p', fn ($j) => $j->on('suppliers.id', '=', 'p.supplier_id'))
            ->leftJoinSub($returnsSub, 'r', fn ($j) => $j->on('suppliers.id', '=', 'r.supplier_id'))
            ->where('suppliers.business_id', $businessId)
            ->whereNull('suppliers.deleted_at')
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq
                    ->where('suppliers.name', 'like', $term)
                    ->orWhere('suppliers.company_name', 'like', $term)
                    ->orWhere('suppliers.gstin', 'like', $term));
            })
            ->selectRaw('
                suppliers.id,
                suppliers.name as supplier_name,
                COALESCE(suppliers.gstin, "Unregistered") as gstin,
                p.invoice_count,
                COALESCE(r.return_count, 0) as return_count,
                p.taxable_amount,
                p.total_tax,
                p.gross_purchases,
                COALESCE(r.returns_total, 0) as returns_total,
                (p.gross_purchases - COALESCE(r.returns_total, 0)) as net_purchases,
                p.last_invoice_date
            ');

        $totalsRow = $this->summarizeSubquery($query, '
                COALESCE(SUM(invoice_count), 0) as invoice_count,
                COALESCE(SUM(gross_purchases), 0) as gross_purchases,
                COALESCE(SUM(returns_total), 0) as returns_total,
                COALESCE(SUM(net_purchases), 0) as net_purchases
            ');

        $sortMap = [
            'supplier_name' => 'suppliers.name',
            'invoice_count' => 'p.invoice_count',
            'gross_purchases' => 'p.gross_purchases',
            'net_purchases' => 'net_purchases',
            'last_invoice_date' => 'p.last_invoice_date',
        ];

        return [
            'rows' => $this->finalizeQuery($query, $filters, $sortMap, 'net_purchases', 'desc', $paginate),
            'totals' => [
                'invoice_count' => (int) ($totalsRow->invoice_count ?? 0),
                'gross_purchases' => round((float) ($totalsRow->gross_purchases ?? 0), 2),
                'returns_total' => round((float) ($totalsRow->returns_total ?? 0), 2),
                'net_purchases' => round((float) ($totalsRow->net_purchases ?? 0), 2),
            ],
        ];
    }

    private function salesBaseQuery(int $businessId, array $branchIds, array $filters): Builder
    {
        $safeBranches = $branchIds ?: [0];

        return DB::table('sales_invoices')
            ->where('sales_invoices.business_id', $businessId)
            ->whereIn('sales_invoices.branch_id', $safeBranches)
            ->where('sales_invoices.status', DocumentStatus::CONFIRMED->value)
            ->whereNull('sales_invoices.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('sales_invoices.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '<=', $filters['date_to']))
            ->when(! empty($filters['product_id']) || ! empty($filters['category_id']), function ($q) use ($filters) {
                $q->whereExists(function ($sub) use ($filters) {
                    $sub->selectRaw('1')
                        ->from('sales_invoice_items')
                        ->join('products', 'sales_invoice_items.product_id', '=', 'products.id')
                        ->whereColumn('sales_invoice_items.sales_invoice_id', 'sales_invoices.id')
                        ->when(! empty($filters['product_id']), fn ($sq) => $sq->where('sales_invoice_items.product_id', (int) $filters['product_id']))
                        ->when(! empty($filters['category_id']), fn ($sq) => $sq->where('products.category_id', (int) $filters['category_id']));
                });
            })
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where('sales_invoices.invoice_number', 'like', $term);
            });
    }

    private function salesAggregateTotals(int $businessId, array $branchIds, array $filters): array
    {
        $row = $this->salesBaseQuery($businessId, $branchIds, $filters)
            ->selectRaw('
                COUNT(DISTINCT sales_invoices.id) as invoice_count,
                COALESCE(SUM(sales_invoices.subtotal), 0) as subtotal,
                COALESCE(SUM(sales_invoices.discount_amount), 0) as discount_amount,
                COALESCE(SUM(sales_invoices.taxable_amount), 0) as taxable_amount,
                COALESCE(SUM(sales_invoices.total_tax), 0) as total_tax,
                COALESCE(SUM(sales_invoices.total_amount), 0) as total_amount
            ')
            ->first();

        return [
            'invoice_count' => (int) ($row->invoice_count ?? 0),
            'subtotal' => round((float) ($row->subtotal ?? 0), 2),
            'discount_amount' => round((float) ($row->discount_amount ?? 0), 2),
            'taxable_amount' => round((float) ($row->taxable_amount ?? 0), 2),
            'total_tax' => round((float) ($row->total_tax ?? 0), 2),
            'total_amount' => round((float) ($row->total_amount ?? 0), 2),
        ];
    }

    private function salesItemBaseQuery(int $businessId, array $branchIds, array $filters): Builder
    {
        $safeBranches = $branchIds ?: [0];

        return DB::table('sales_invoice_items')
            ->join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->join('products', 'sales_invoice_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->where('sales_invoices.business_id', $businessId)
            ->whereIn('sales_invoices.branch_id', $safeBranches)
            ->where('sales_invoices.status', DocumentStatus::CONFIRMED->value)
            ->whereNull('sales_invoices.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('sales_invoices.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['date_from']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '>=', $filters['date_from']))
            ->when(! empty($filters['date_to']), fn ($q) => $q->whereDate('sales_invoices.invoice_date', '<=', $filters['date_to']))
            ->when(! empty($filters['product_id']), fn ($q) => $q->where('products.id', (int) $filters['product_id']))
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('products.category_id', (int) $filters['category_id']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq
                    ->where('products.name', 'like', $term)
                    ->orWhere('products.sku', 'like', $term)
                    ->orWhere('categories.name', 'like', $term));
            });
    }

    private function stockBaseQuery(int $businessId, array $branchIds, array $filters): Builder
    {
        $safeBranches = $branchIds ?: [0];

        return DB::table('stocks')
            ->join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->join('branches', 'warehouses.branch_id', '=', 'branches.id')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->leftJoin('units', 'products.unit_id', '=', 'units.id')
            ->where('products.business_id', $businessId)
            ->whereIn('warehouses.branch_id', $safeBranches)
            ->whereNull('products.deleted_at')
            ->whereNull('warehouses.deleted_at')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('stocks.warehouse_id', (int) $filters['warehouse_id']))
            ->when(! empty($filters['product_id']), fn ($q) => $q->where('products.id', (int) $filters['product_id']))
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('products.category_id', (int) $filters['category_id']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . trim((string) $filters['search']) . '%';
                $q->where(fn ($sq) => $sq
                    ->where('products.name', 'like', $term)
                    ->orWhere('products.sku', 'like', $term)
                    ->orWhere('warehouses.name', 'like', $term));
            });
    }

    private function summarizeSubquery(Builder $query, string $selectRaw): ?object
    {
        return DB::query()->fromSub(clone $query, 'sub')->selectRaw($selectRaw)->first();
    }

    /**
     * @param  array<string, string>  $sortMap
     */
    private function finalizeQuery(
        Builder $query,
        array $filters,
        array $sortMap,
        string $defaultSort,
        string $defaultDir,
        bool $paginate,
    ): LengthAwarePaginator|Collection {
        $sortKey = (string) ($filters['sort_by'] ?? $defaultSort);
        $sortCol = $sortMap[$sortKey] ?? ($sortMap[$defaultSort] ?? $defaultSort);
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? $defaultDir)) === 'asc' ? 'asc' : 'desc';

        $query->orderBy($sortCol, $sortDir);

        if (! $paginate) {
            return $query->get();
        }

        $perPage = min(100, max(10, (int) ($filters['per_page'] ?? 25)));

        return $query->paginate($perPage)->withQueryString();
    }

    private function monthBucketExpr(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    private function yearBucketExpr(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%Y', {$column}) AS INTEGER)"
            : "YEAR({$column})";
    }
}
