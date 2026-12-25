<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Product;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseReturn;
use App\Models\SalesCreditNote;
use App\Models\SalesInvoice;
use App\Models\SalesReturn;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesAndPurchaseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
        $this->business = Business::firstOrFail();
        $this->gjBranch = Branch::where('code', 'GJ-HQ')->firstOrFail();
        $this->gjWarehouse = Warehouse::where('code', 'WH-AMD-01')->firstOrFail();
        $this->gjCustomer = Customer::where('gstin', '24AABCN4512K1Z3')->firstOrFail();
        $this->mhSupplier = Supplier::where('gstin', '27AAACB7741D1Z8')->firstOrFail();
        $this->product = Product::where('sku', 'ELC-RTR-001')->firstOrFail(); // GST 18%
        $this->stockService = app(StockService::class);
    }

    public function test_sales_invoice_create_confirm_deducts_stock_and_exports_pdf(): void
    {
        $this->stockService->addStock(
            $this->business->id,
            $this->gjWarehouse->id,
            $this->product->id,
            15,
            3200,
            StockMovementType::ADJUSTMENT_IN
        );

        // 1. Create as draft
        $createRes = $this->actingAs($this->admin)->post(route('sales-invoices.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'customer_id' => $this->gjCustomer->id,
            'invoice_date' => now()->toDateString(),
            'action' => 'draft',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 5,
                    'unit_price' => 4000.00,
                    'discount_percent' => 0,
                ],
            ],
        ]);

        $invoice = SalesInvoice::latest('id')->firstOrFail();
        $createRes->assertRedirect(route('sales-invoices.show', $invoice));
        $this->assertSame(DocumentStatus::DRAFT, $invoice->status);
        // Stock not yet deducted in draft
        $this->assertSame('15.0000', $this->stockService->getAvailableStock($this->gjWarehouse->id, $this->product->id));

        // 2. Confirm invoice -> deducts stock
        $confirmRes = $this->actingAs($this->admin)
            ->post(route('sales-invoices.confirm', $invoice));
        $confirmRes->assertRedirect(route('sales-invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame(DocumentStatus::CONFIRMED, $invoice->status);
        $this->assertSame('10.0000', $this->stockService->getAvailableStock($this->gjWarehouse->id, $this->product->id));
        $this->assertSame('20000.00', number_format((float) $invoice->taxable_amount, 2, '.', ''));
        $this->assertSame('3600.00', number_format((float) $invoice->total_tax, 2, '.', ''));
        $this->assertSame('23600.00', number_format((float) $invoice->total_amount, 2, '.', ''));

        // 3. Export PDF
        $pdfRes = $this->actingAs($this->admin)->get(route('sales-invoices.pdf', $invoice));
        $pdfRes->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');
    }

    public function test_sales_return_with_credit_note_restores_stock(): void
    {
        $this->stockService->addStock(
            $this->business->id,
            $this->gjWarehouse->id,
            $this->product->id,
            10,
            3200,
            StockMovementType::ADJUSTMENT_IN
        );

        // Confirm a sale of 4 units (stock becomes 6)
        $this->actingAs($this->admin)->post(route('sales-invoices.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'customer_id' => $this->gjCustomer->id,
            'invoice_date' => now()->toDateString(),
            'action' => 'confirm',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 4,
                    'unit_price' => 4000.00,
                ],
            ],
        ]);
        $invoice = SalesInvoice::latest('id')->firstOrFail();
        $this->assertSame('6.0000', $this->stockService->getAvailableStock($this->gjWarehouse->id, $this->product->id));

        // Create & confirm sales return for 2 units with credit note
        $returnRes = $this->actingAs($this->admin)->post(route('sales-returns.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'customer_id' => $this->gjCustomer->id,
            'sales_invoice_id' => $invoice->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Damaged in transit',
            'generate_credit_note' => 1,
            'action' => 'confirm',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 2,
                    'unit_price' => 4000.00,
                ],
            ],
        ]);

        $salesReturn = SalesReturn::latest('id')->firstOrFail();
        $returnRes->assertRedirect(route('sales-returns.show', $salesReturn));
        $this->assertSame(DocumentStatus::CONFIRMED, $salesReturn->status);

        // Stock restored from 6 to 8
        $this->assertSame('8.0000', $this->stockService->getAvailableStock($this->gjWarehouse->id, $this->product->id));

        // Credit note generated and PDF exportable
        $creditNote = SalesCreditNote::where('sales_return_id', $salesReturn->id)->firstOrFail();
        $this->assertSame(DocumentStatus::CONFIRMED, $creditNote->status);
        $this->actingAs($this->admin)
            ->get(route('sales-credit-notes.pdf', $creditNote))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_purchase_invoice_confirm_adds_stock_and_updates_wac(): void
    {
        // Initial stock: 10 units @ 3000.00
        $this->stockService->addStock(
            $this->business->id,
            $this->gjWarehouse->id,
            $this->product->id,
            10,
            3000,
            StockMovementType::ADJUSTMENT_IN
        );

        // Purchase 10 units @ 3600.00 -> new qty = 20, new WAC = 3300.0000
        $createRes = $this->actingAs($this->admin)->post(route('purchase-invoices.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'supplier_id' => $this->mhSupplier->id,
            'supplier_invoice_number' => 'SUP-INV-9001',
            'invoice_date' => now()->toDateString(),
            'action' => 'confirm',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 10,
                    'unit_cost' => 3600.00,
                    'discount_percent' => 0,
                ],
            ],
        ]);

        $purchaseInvoice = PurchaseInvoice::latest('id')->firstOrFail();
        $createRes->assertRedirect(route('purchase-invoices.show', $purchaseInvoice));
        $this->assertSame(DocumentStatus::CONFIRMED, $purchaseInvoice->status);

        $this->assertSame('20.0000', $this->stockService->getAvailableStock($this->gjWarehouse->id, $this->product->id));
        $this->assertSame('3300.0000', $this->stockService->getAverageCost($this->gjWarehouse->id, $this->product->id));
    }

    public function test_purchase_return_confirm_deducts_stock(): void
    {
        $this->stockService->addStock(
            $this->business->id,
            $this->gjWarehouse->id,
            $this->product->id,
            12,
            3200,
            StockMovementType::PURCHASE
        );

        $returnRes = $this->actingAs($this->admin)->post(route('purchase-returns.store'), [
            'branch_id' => $this->gjBranch->id,
            'warehouse_id' => $this->gjWarehouse->id,
            'supplier_id' => $this->mhSupplier->id,
            'return_date' => now()->toDateString(),
            'reason' => 'Defective batch returned',
            'action' => 'confirm',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 3,
                    'unit_cost' => 3200.00,
                ],
            ],
        ]);

        $purchaseReturn = PurchaseReturn::latest('id')->firstOrFail();
        $returnRes->assertRedirect(route('purchase-returns.show', $purchaseReturn));
        $this->assertSame(DocumentStatus::CONFIRMED, $purchaseReturn->status);
        $this->assertSame('9.0000', $this->stockService->getAvailableStock($this->gjWarehouse->id, $this->product->id));

        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->gjWarehouse->id,
            'product_id' => $this->product->id,
            'movement_type' => StockMovementType::PURCHASE_RETURN->value,
            'reference_type' => 'purchase_return',
            'reference_id' => $purchaseReturn->id,
        ]);
    }
}
