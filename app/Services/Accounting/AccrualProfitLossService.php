<?php

namespace App\Services\Accounting;

use App\Enums\DocumentStatus;
use App\Enums\ExpenseStatus;
use App\Enums\StockMovementType;
use Illuminate\Support\Facades\DB;

class AccrualProfitLossService
{
    /**
     * Generate an accrual-only Profit & Loss statement for the given business,
     * authorized branch IDs, optional warehouse, and date range.
     *
     * @param  array<int, int>  $branchIds
     * @return array<string, mixed>
     */
    public function generate(
        int $businessId,
        array $branchIds,
        ?int $warehouseId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
    ): array {
        $safeBranchIds = $branchIds ?: [0];

        $salesRow = DB::table('sales_invoices')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranchIds)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($dateFrom, fn ($q) => $q->whereDate('invoice_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('invoice_date', '<=', $dateTo))
            ->selectRaw('
                COALESCE(SUM(taxable_amount), 0) as gross_sales_excl_gst,
                COALESCE(SUM(total_tax), 0) as gst_collected,
                COALESCE(SUM(total_amount), 0) as gross_sales_incl_gst,
                COUNT(*) as invoice_count
            ')
            ->first();

        $returnsRow = DB::table('sales_returns')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranchIds)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('deleted_at')
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->when($dateFrom, fn ($q) => $q->whereDate('return_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('return_date', '<=', $dateTo))
            ->selectRaw('
                COALESCE(SUM(taxable_amount), 0) as returns_excl_gst,
                COALESCE(SUM(total_tax), 0) as returns_gst,
                COUNT(*) as return_count
            ')
            ->first();

        // Only standalone credit notes (not linked to a sales_return) avoid double-counting returns.
        $creditNotesRow = DB::table('sales_credit_notes')
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $safeBranchIds)
            ->where('status', DocumentStatus::CONFIRMED->value)
            ->whereNull('sales_return_id')
            ->whereNull('deleted_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('credit_note_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('credit_note_date', '<=', $dateTo))
            ->selectRaw('
                COALESCE(SUM(subtotal), 0) as credit_notes_excl_gst,
                COALESCE(SUM(total_tax), 0) as credit_notes_gst,
                COUNT(*) as credit_note_count
            ')
            ->first();

        // COGS from WAC stock movements (sales outbound minus sales_return inbound)
        $cogsRows = DB::table('stock_movements')
            ->join('warehouses', 'stock_movements.warehouse_id', '=', 'warehouses.id')
            ->where('stock_movements.business_id', $businessId)
            ->whereIn('warehouses.branch_id', $safeBranchIds)
            ->whereIn('stock_movements.movement_type', [
                StockMovementType::SALE->value,
                StockMovementType::SALES_RETURN->value,
            ])
            ->when($warehouseId, fn ($q) => $q->where('stock_movements.warehouse_id', $warehouseId))
            ->when($dateFrom, fn ($q) => $q->whereDate('stock_movements.created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('stock_movements.created_at', '<=', $dateTo))
            ->groupBy('stock_movements.movement_type')
            ->selectRaw('
                stock_movements.movement_type,
                COALESCE(SUM(ABS(stock_movements.quantity) * stock_movements.unit_cost), 0) as movement_cost
            ')
            ->pluck('movement_cost', 'movement_type');

        $salesCogs = (float) ($cogsRows[StockMovementType::SALE->value] ?? 0);
        $salesReturnCogs = (float) ($cogsRows[StockMovementType::SALES_RETURN->value] ?? 0);
        $netCogs = round($salesCogs - $salesReturnCogs, 2);

        $expenseBreakdown = DB::table('expenses')
            ->join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->where('expenses.business_id', $businessId)
            ->whereIn('expenses.branch_id', $safeBranchIds)
            ->where('expenses.status', ExpenseStatus::RECORDED->value)
            ->whereNull('expenses.deleted_at')
            ->when($dateFrom, fn ($q) => $q->whereDate('expenses.expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expenses.expense_date', '<=', $dateTo))
            ->groupBy('expense_categories.id', 'expense_categories.name')
            ->orderByDesc(DB::raw('SUM(expenses.amount)'))
            ->selectRaw('
                expense_categories.id as category_id,
                expense_categories.name as category_name,
                COALESCE(SUM(expenses.amount), 0) as amount_excl_tax,
                COALESCE(SUM(expenses.tax_amount), 0) as tax_amount,
                COALESCE(SUM(expenses.total_amount), 0) as total_amount,
                COUNT(*) as expense_count
            ')
            ->get()
            ->map(fn ($row) => [
                'category_id' => (int) $row->category_id,
                'category_name' => $row->category_name,
                'amount_excl_tax' => round((float) $row->amount_excl_tax, 2),
                'tax_amount' => round((float) $row->tax_amount, 2),
                'total_amount' => round((float) $row->total_amount, 2),
                'expense_count' => (int) $row->expense_count,
            ])
            ->all();

        $grossSalesExclGst = round((float) ($salesRow->gross_sales_excl_gst ?? 0), 2);
        $returnsExclGst = round((float) ($returnsRow->returns_excl_gst ?? 0), 2);
        $creditNotesExclGst = round((float) ($creditNotesRow->credit_notes_excl_gst ?? 0), 2);
        $netRevenue = round($grossSalesExclGst - $returnsExclGst - $creditNotesExclGst, 2);

        $gstCollected = round(
            (float) ($salesRow->gst_collected ?? 0)
            - (float) ($returnsRow->returns_gst ?? 0)
            - (float) ($creditNotesRow->credit_notes_gst ?? 0),
            2
        );

        $grossProfit = round($netRevenue - $netCogs, 2);
        $grossMarginPercent = $netRevenue > 0 ? round(($grossProfit / $netRevenue) * 100, 2) : 0.0;

        $totalOperatingExpenses = round(array_sum(array_column($expenseBreakdown, 'amount_excl_tax')), 2);
        $totalExpenseTax = round(array_sum(array_column($expenseBreakdown, 'tax_amount')), 2);

        $netProfit = round($grossProfit - $totalOperatingExpenses, 2);
        $netMarginPercent = $netRevenue > 0 ? round(($netProfit / $netRevenue) * 100, 2) : 0.0;

        return [
            'gross_sales_excl_gst' => $grossSalesExclGst,
            'sales_returns_excl_gst' => $returnsExclGst,
            'credit_notes_excl_gst' => $creditNotesExclGst,
            'net_revenue' => $netRevenue,
            'gst_collected_excluded' => $gstCollected,
            'invoice_count' => (int) ($salesRow->invoice_count ?? 0),
            'return_count' => (int) ($returnsRow->return_count ?? 0),
            'credit_note_count' => (int) ($creditNotesRow->credit_note_count ?? 0),
            'sales_cogs' => round($salesCogs, 2),
            'sales_return_cogs_reversal' => round($salesReturnCogs, 2),
            'net_cogs' => $netCogs,
            'gross_profit' => $grossProfit,
            'gross_margin_percent' => $grossMarginPercent,
            'expense_breakdown' => $expenseBreakdown,
            'total_operating_expenses' => $totalOperatingExpenses,
            'total_expense_tax_excluded' => $totalExpenseTax,
            'net_profit' => $netProfit,
            'net_margin_percent' => $netMarginPercent,
            'accounting_basis_note' => 'Accrual-only statement: Revenue is recognized from confirmed sales invoices net of confirmed sales returns and standalone credit notes (excluding GST collected). COGS is computed from Weighted Average Cost (WAC) stock movements. Operating expenses reflect recorded pre-tax expenses. Cash flow, customer/supplier outstanding balances, and payment settlements are excluded.',
        ];
    }
}
