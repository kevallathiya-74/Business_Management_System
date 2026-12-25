<?php

namespace Tests\Feature;

use App\Enums\ExpenseStatus;
use App\Enums\StockMovementType;
use App\Http\Controllers\ReportController;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Accounting\AccrualProfitLossService;
use App\Services\Exports\ExportService;
use App\Services\Inventory\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndExportsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $staff;

    private Business $business;

    private Branch $gjBranch;

    private Warehouse $gjWarehouse;

    private Customer $gjCustomer;

    private Supplier $mhSupplier;

    private Product $product;

    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@bms.local')->firstOrFail();
        $this->staff = User::where('email', 'staff@bms.local')->firstOrFail();
        $this->business = Business::firstOrFail();
        $this->gjBranch = Branch::where('code', 'GJ-HQ')->firstOrFail();
        $this->gjWarehouse = Warehouse::where('code', 'WH-AMD-01')->firstOrFail();
        $this->gjCustomer = Customer::where('gstin', '24AABCN4512K1Z3')->firstOrFail();
        $this->mhSupplier = Supplier::where('gstin', '27AAACB7741D1Z8')->firstOrFail();
        $this->product = Product::where('sku', 'ELC-RTR-001')->firstOrFail();
        $this->stockService = app(StockService::class);
    }

    private function seedSampleTransactions(): void
    {
        // Purchase 10 units @ 3000.00 (inter-state supplier 27 -> 24, 18% IGST)
        $this->actingAs($this->admin)->post(route('purchase-invoices.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'supplier_id' => $this->mhSupplier->id,
            'supplier_invoice_number' => 'SUP-RPT-001',
            'invoice_date' => now()->toDateString(),
            'action' => 'confirm',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 10, 'unit_cost' => 3000.00],
            ],
        ]);

        // Sell 5 units @ 4000.00 (intra-state customer 24 -> 24, 18% CGST+SGST)
        // Taxable = 20000, GST = 3600, COGS = 5 * 3000 = 15000
        $this->actingAs($this->admin)->post(route('sales-invoices.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'customer_id' => $this->gjCustomer->id,
            'invoice_date' => now()->toDateString(),
            'action' => 'confirm',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 5, 'unit_price' => 4000.00],
            ],
        ]);

        // Return 1 unit @ 4000.00
        // Net Revenue = 20000 - 4000 = 16000, Net COGS = 15000 - 3000 = 12000, Gross Profit = 4000
        $this->actingAs($this->admin)->post(route('sales-returns.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'customer_id' => $this->gjCustomer->id,
            'return_date' => now()->toDateString(),
            'generate_credit_note' => 1,
            'action' => 'confirm',
            'items' => [
                ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 4000.00],
            ],
        ]);

        // Expense: 1000.00 excl tax (+ 180 tax)
        // Net Profit = 4000 - 1000 = 3000
        $expCat = ExpenseCategory::firstOrFail();
        Expense::create([
            'business_id' => $this->business->id,
            'branch_id' => $this->gjBranch->id,
            'expense_category_id' => $expCat->id,
            'expense_number' => 'EXP-RPT-001',
            'title' => 'Branch utilities',
            'expense_date' => now()->toDateString(),
            'amount' => 1000.00,
            'tax_amount' => 180.00,
            'total_amount' => 1180.00,
            'status' => ExpenseStatus::RECORDED,
            'description' => 'Branch utilities',
            'created_by' => $this->admin->id,
        ]);
    }

    public function test_all_16_report_keys_render_with_real_database_data(): void
    {
        $this->seedSampleTransactions();

        $reportKeys = array_keys(ReportController::REPORT_CATALOG);
        $this->assertCount(16, $reportKeys);

        $indexResponse = $this->actingAs($this->admin)->get(route('reports.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee(route('reports.show', 'daily-sales'), false);
        $indexResponse->assertDontSee(route('reports.show', '0'), false);

        foreach ($reportKeys as $key) {
            $this->actingAs($this->admin)
                ->get(route('reports.show', $key))
                ->assertOk();
        }
    }

    public function test_accrual_profit_and_loss_calculation(): void
    {
        $this->seedSampleTransactions();

        /** @var AccrualProfitLossService $pnlService */
        $pnlService = app(AccrualProfitLossService::class);
        $pnl = $pnlService->generate($this->business->id, [$this->gjBranch->id]);

        $this->assertSame(20000.0, $pnl['gross_sales_excl_gst']);
        $this->assertSame(4000.0, $pnl['sales_returns_excl_gst']);
        $this->assertSame(16000.0, $pnl['net_revenue']);
        $this->assertSame(15000.0, $pnl['sales_cogs']);
        $this->assertSame(3000.0, $pnl['sales_return_cogs_reversal']);
        $this->assertSame(12000.0, $pnl['net_cogs']);
        $this->assertSame(4000.0, $pnl['gross_profit']);
        $this->assertSame(1000.0, $pnl['total_operating_expenses']);
        $this->assertSame(3000.0, $pnl['net_profit']);
    }

    public function test_gst_report_renders_output_input_and_hsn_summary(): void
    {
        $this->seedSampleTransactions();

        $response = $this->actingAs($this->admin)->get(route('reports.gst'));
        $response->assertOk();
        $response->assertViewHas('gst', function (array $gst): bool {
            // Output GST: 3600 (sale) - 720 (return) = 2880; Input GST: 5400 (purchase)
            return abs($gst['output']['total_tax'] - 2880.0) < 0.01
                && abs($gst['input']['total_tax'] - 5400.0) < 0.01
                && $gst['hsn_rows']->isNotEmpty();
        });
    }

    public function test_xlsx_csv_and_pdf_export_downloads_succeed(): void
    {
        $this->seedSampleTransactions();

        // Standard report exports
        $xlsx = $this->actingAs($this->admin)->get(route('reports.export', ['report' => 'daily-sales', 'format' => 'xlsx']));
        $xlsx->assertOk();
        $xlsx->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringStartsWith('PK', $xlsx->streamedContent());

        $csv = $this->actingAs($this->admin)->get(route('reports.export', ['report' => 'daily-sales', 'format' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));

        $pdf = $this->actingAs($this->admin)->get(route('reports.export', ['report' => 'daily-sales', 'format' => 'pdf']));
        $pdf->assertOk();
        $pdf->assertHeader('content-type', 'application/pdf');

        // GST report exports
        $this->actingAs($this->admin)
            ->get(route('reports.gst.export', ['format' => 'csv', 'section' => 'hsn']))
            ->assertOk();
    }

    public function test_csv_formula_injection_is_neutralized(): void
    {
        /** @var ExportService $exportService */
        $exportService = app(ExportService::class);

        $this->assertSame("'=CMD()", $exportService->sanitizeCell('=CMD()'));
        $this->assertSame("'+1", $exportService->sanitizeCell('+1'));
        $this->assertSame("'-1", $exportService->sanitizeCell('-1'));
        $this->assertSame("'@SUM", $exportService->sanitizeCell('@SUM'));
        $this->assertSame('Safe Text', $exportService->sanitizeCell('Safe Text'));

        // Ensure product has stock before creating confirmed invoices
        $this->stockService->addStock($this->business->id, $this->gjWarehouse->id, $this->product->id, 10, 100, StockMovementType::ADJUSTMENT_IN);

        // End-to-end CSV export test with dangerous customer names in DB
        foreach (['=CMD()', '+1', '-1', '@SUM'] as $payload) {
            $customer = Customer::create([
                'business_id' => $this->business->id,
                'name' => $payload,
                'is_active' => true,
            ]);

            $this->actingAs($this->admin)->post(route('sales-invoices.store'), [
                'branch_id' => $this->gjBranch->id,
                'warehouse_id' => $this->gjWarehouse->id,
                'customer_id' => $customer->id,
                'invoice_date' => now()->toDateString(),
                'action' => 'confirm',
                'items' => [
                    ['product_id' => $this->product->id, 'quantity' => 1, 'unit_price' => 100.00],
                ],
            ]);
        }
        $csvRes = $this->actingAs($this->admin)->get(route('reports.export', ['report' => 'customer-ledger', 'format' => 'csv']));
        $csvRes->assertOk();
        $content = $csvRes->streamedContent();

        $this->assertStringContainsString("'=CMD()", $content);
        $this->assertStringContainsString("'+1", $content);
        $this->assertStringContainsString("'-1", $content);
        $this->assertStringContainsString("'@SUM", $content);
    }

    public function test_unauthorized_export_is_blocked_with_403(): void
    {
        $this->actingAs($this->staff)
            ->get(route('reports.export', ['report' => 'daily-sales', 'format' => 'csv']))
            ->assertForbidden();

        $this->actingAs($this->staff)
            ->get(route('reports.gst.export', ['format' => 'xlsx']))
            ->assertForbidden();
    }
}
