<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\StockMovementType;
use App\Enums\StockTransferStatus;
use App\Models\Business;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class InventoryAndStockTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Business $business;

    private Warehouse $whA;

    private Warehouse $whB;

    private Product $product;

    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@bms.local')->firstOrFail();
        $this->business = Business::firstOrFail();
        $this->whA = Warehouse::where('code', 'WH-AMD-01')->firstOrFail();
        $this->whB = Warehouse::where('code', 'WH-SRT-02')->firstOrFail();
        $this->product = Product::where('sku', 'ELC-RTR-001')->firstOrFail();
        $this->stockService = app(StockService::class);
    }

    public function test_stock_adjustment_create_and_confirm_updates_stock_and_movements(): void
    {
        $createRes = $this->actingAs($this->admin)->post(route('stock-adjustments.store'), [
            'warehouse_id' => $this->whA->id,
            'adjustment_date' => now()->toDateString(),
            'reason' => 'Opening inventory count',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity_change' => 25,
                    'unit_cost' => 3000.00,
                ],
            ],
        ]);

        $adjustment = StockAdjustment::latest('id')->firstOrFail();
        $createRes->assertRedirect(route('stock-adjustments.show', $adjustment));
        $this->assertSame(DocumentStatus::DRAFT, $adjustment->status);

        // Confirm adjustment
        $confirmRes = $this->actingAs($this->admin)
            ->post(route('stock-adjustments.confirm', $adjustment));

        $confirmRes->assertRedirect(route('stock-adjustments.show', $adjustment));
        $adjustment->refresh();
        $this->assertSame(DocumentStatus::CONFIRMED, $adjustment->status);

        $stock = Stock::where('warehouse_id', $this->whA->id)
            ->where('product_id', $this->product->id)
            ->firstOrFail();

        $this->assertSame('25.0000', (string) $stock->quantity);
        $this->assertSame('3000.0000', (string) $stock->avg_cost);

        $this->assertDatabaseHas('stock_movements', [
            'warehouse_id' => $this->whA->id,
            'product_id' => $this->product->id,
            'movement_type' => StockMovementType::ADJUSTMENT_IN->value,
            'reference_type' => StockAdjustment::class,
            'reference_id' => $adjustment->id,
        ]);
    }

    public function test_stock_transfer_dispatch_and_receive_moves_stock_between_warehouses(): void
    {
        // Seed 20 units @ 3200 in WH-AMD-01
        $this->stockService->addStock(
            $this->business->id,
            $this->whA->id,
            $this->product->id,
            20,
            3200,
            StockMovementType::ADJUSTMENT_IN
        );

        $createRes = $this->actingAs($this->admin)->post(route('stock-transfers.store'), [
            'from_warehouse_id' => $this->whA->id,
            'to_warehouse_id' => $this->whB->id,
            'transfer_date' => now()->toDateString(),
            'notes' => 'Rebalancing stock to Surat depot',
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'quantity' => 8,
                ],
            ],
        ]);

        $transfer = StockTransfer::latest('id')->firstOrFail();
        $createRes->assertRedirect(route('stock-transfers.show', $transfer));
        $this->assertSame(StockTransferStatus::DRAFT, $transfer->status);

        // Dispatch
        $this->actingAs($this->admin)
            ->post(route('stock-transfers.dispatch', $transfer))
            ->assertRedirect(route('stock-transfers.show', $transfer));

        $transfer->refresh();
        $this->assertSame(StockTransferStatus::IN_TRANSIT, $transfer->status);
        $this->assertSame('12.0000', $this->stockService->getAvailableStock($this->whA->id, $this->product->id));
        $this->assertSame('0.0000', $this->stockService->getAvailableStock($this->whB->id, $this->product->id));

        // Receive
        $this->actingAs($this->admin)
            ->post(route('stock-transfers.receive', $transfer))
            ->assertRedirect(route('stock-transfers.show', $transfer));

        $transfer->refresh();
        $this->assertSame(StockTransferStatus::RECEIVED, $transfer->status);
        $this->assertSame('12.0000', $this->stockService->getAvailableStock($this->whA->id, $this->product->id));
        $this->assertSame('8.0000', $this->stockService->getAvailableStock($this->whB->id, $this->product->id));
        $this->assertSame('3200.0000', $this->stockService->getAverageCost($this->whB->id, $this->product->id));
    }

    public function test_weighted_average_cost_calculation_is_accurate(): void
    {
        // Batch 1: 10 units @ 100.00 -> WAC = 100.0000
        $this->stockService->addStock(
            $this->business->id,
            $this->whA->id,
            $this->product->id,
            10,
            100,
            StockMovementType::PURCHASE
        );
        $this->assertSame('100.0000', $this->stockService->getAverageCost($this->whA->id, $this->product->id));

        // Batch 2: 5 units @ 160.00 -> Total value = 1000 + 800 = 1800 / 15 = 120.0000
        $this->stockService->addStock(
            $this->business->id,
            $this->whA->id,
            $this->product->id,
            5,
            160,
            StockMovementType::PURCHASE
        );
        $this->assertSame('15.0000', $this->stockService->getAvailableStock($this->whA->id, $this->product->id));
        $this->assertSame('120.0000', $this->stockService->getAverageCost($this->whA->id, $this->product->id));

        // Deduct 5 units -> WAC stays 120.0000
        $this->stockService->deductStock(
            $this->business->id,
            $this->whA->id,
            $this->product->id,
            5,
            StockMovementType::SALE
        );
        $this->assertSame('10.0000', $this->stockService->getAvailableStock($this->whA->id, $this->product->id));
        $this->assertSame('120.0000', $this->stockService->getAverageCost($this->whA->id, $this->product->id));
    }

    public function test_negative_stock_is_prevented(): void
    {
        $this->stockService->addStock(
            $this->business->id,
            $this->whA->id,
            $this->product->id,
            5,
            100,
            StockMovementType::ADJUSTMENT_IN
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Insufficient stock');

        $this->stockService->deductStock(
            $this->business->id,
            $this->whA->id,
            $this->product->id,
            6,
            StockMovementType::SALE
        );
    }

    public function test_transaction_rolls_back_completely_on_failure(): void
    {
        $this->stockService->addStock(
            $this->business->id,
            $this->whA->id,
            $this->product->id,
            10,
            500,
            StockMovementType::ADJUSTMENT_IN
        );

        $initialMovements = StockMovement::count();

        try {
            DB::transaction(function (): void {
                // Deduct 4 from WH-A
                $this->stockService->deductStock(
                    $this->business->id,
                    $this->whA->id,
                    $this->product->id,
                    4,
                    StockMovementType::TRANSFER_OUT
                );

                // Simulate mid-transaction failure before destination add completes
                throw new RuntimeException('Simulated database failure during transfer');
            });
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulated database failure during transfer', $e->getMessage());
        }

        // WH-A stock and movement count must be completely unchanged
        $this->assertSame('10.0000', $this->stockService->getAvailableStock($this->whA->id, $this->product->id));
        $this->assertSame($initialMovements, StockMovement::count());
    }
}
