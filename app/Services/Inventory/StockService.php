<?php

namespace App\Services\Inventory;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class StockService
{
    private const SCALE = 4;
    private const CALC_SCALE = 8;

    /**
     * Add inbound stock to a warehouse, recalculate Weighted Average Cost (avg_cost),
     * and append an immutable stock movement record.
     *
     * Returns null when the product has track_inventory = false.
     */
    public function addStock(
        int $businessId,
        int $warehouseId,
        int $productId,
        float|string $quantity,
        float|string $unitCost,
        StockMovementType $movementType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $createdBy = null,
    ): ?Stock {
        $qtyStr = $this->formatDecimal($quantity, self::SCALE);
        $costStr = $this->formatDecimal($unitCost, self::SCALE);

        if (bccomp($qtyStr, '0.0000', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Inbound stock quantity must be greater than zero.');
        }

        if (bccomp($costStr, '0.0000', self::SCALE) < 0) {
            throw new InvalidArgumentException('Inbound unit cost cannot be negative.');
        }

        $product = Product::query()->findOrFail($productId);
        if (! $product->track_inventory) {
            return null;
        }

        return DB::transaction(function () use (
            $businessId,
            $warehouseId,
            $productId,
            $qtyStr,
            $costStr,
            $movementType,
            $referenceType,
            $referenceId,
            $notes,
            $createdBy
        ): Stock {
            Stock::query()->firstOrCreate(
                ['warehouse_id' => $warehouseId, 'product_id' => $productId],
                ['quantity' => '0.0000', 'reserved_quantity' => '0.0000', 'avg_cost' => '0.0000']
            );

            $stock = Stock::query()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->firstOrFail();

            $currentQty = $this->formatDecimal((string) $stock->quantity, self::SCALE);
            $currentAvg = $this->formatDecimal((string) $stock->avg_cost, self::SCALE);
            $newQty = bcadd($currentQty, $qtyStr, self::SCALE);

            if (bccomp($currentQty, '0.0000', self::SCALE) <= 0) {
                $newAvgCost = $costStr;
            } else {
                $existingValue = bcmul($currentQty, $currentAvg, self::CALC_SCALE);
                $inboundValue = bcmul($qtyStr, $costStr, self::CALC_SCALE);
                $totalValue = bcadd($existingValue, $inboundValue, self::CALC_SCALE);
                $newAvgCost = $this->bcRound(bcdiv($totalValue, $newQty, self::CALC_SCALE), self::SCALE);
            }

            $stock->quantity = $newQty;
            $stock->avg_cost = $newAvgCost;
            $stock->save();

            StockMovement::query()->create([
                'business_id' => $businessId,
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'movement_type' => $movementType,
                'quantity' => $qtyStr,
                'unit_cost' => $costStr,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $createdBy,
                'created_at' => now(),
            ]);

            return $stock->fresh();
        });
    }

    /**
     * Deduct outbound stock from a warehouse with negative-stock prevention
     * and append an immutable negative-quantity stock movement record.
     *
     * Returns null when the product has track_inventory = false.
     */
    public function deductStock(
        int $businessId,
        int $warehouseId,
        int $productId,
        float|string $quantity,
        StockMovementType $movementType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $createdBy = null,
        float|string|null $unitCost = null,
    ): ?Stock {
        $qtyStr = $this->formatDecimal($quantity, self::SCALE);

        if (bccomp($qtyStr, '0.0000', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Outbound stock quantity must be greater than zero.');
        }

        $product = Product::query()->findOrFail($productId);
        if (! $product->track_inventory) {
            return null;
        }

        return DB::transaction(function () use (
            $businessId,
            $warehouseId,
            $product,
            $productId,
            $qtyStr,
            $movementType,
            $referenceType,
            $referenceId,
            $notes,
            $createdBy,
            $unitCost
        ): Stock {
            $stock = Stock::query()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->lockForUpdate()
                ->first();

            $currentQty = $stock ? $this->formatDecimal((string) $stock->quantity, self::SCALE) : '0.0000';
            $reservedQty = $stock ? $this->formatDecimal((string) $stock->reserved_quantity, self::SCALE) : '0.0000';
            $availableQty = bcsub($currentQty, $reservedQty, self::SCALE);

            if (! $stock || bccomp($availableQty, $qtyStr, self::SCALE) < 0) {
                throw new RuntimeException(
                    "Insufficient stock for {$product->name} ({$product->sku}). Available: {$availableQty}, requested: {$qtyStr}."
                );
            }

            $stock->quantity = bcsub($currentQty, $qtyStr, self::SCALE);
            $stock->save();

            $movementUnitCost = $unitCost !== null
                ? $this->formatDecimal($unitCost, self::SCALE)
                : $this->formatDecimal((string) $stock->avg_cost, self::SCALE);

            StockMovement::query()->create([
                'business_id' => $businessId,
                'warehouse_id' => $warehouseId,
                'product_id' => $productId,
                'movement_type' => $movementType,
                'quantity' => '-' . $qtyStr,
                'unit_cost' => $movementUnitCost,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
                'created_by' => $createdBy,
                'created_at' => now(),
            ]);

            return $stock->fresh();
        });
    }

    /**
     * Atomically transfer stock between two warehouses within the same transaction.
     *
     * @return array{from_stock: ?Stock, to_stock: ?Stock, unit_cost: string}
     */
    public function transferStock(
        int $businessId,
        int $fromWarehouseId,
        int $toWarehouseId,
        int $productId,
        float|string $quantity,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $notes = null,
        ?int $createdBy = null,
    ): array {
        if ($fromWarehouseId === $toWarehouseId) {
            throw new InvalidArgumentException('Source and destination warehouses must be different.');
        }

        return DB::transaction(function () use (
            $businessId,
            $fromWarehouseId,
            $toWarehouseId,
            $productId,
            $quantity,
            $referenceType,
            $referenceId,
            $notes,
            $createdBy
        ): array {
            $fromStock = $this->deductStock(
                $businessId,
                $fromWarehouseId,
                $productId,
                $quantity,
                StockMovementType::TRANSFER_OUT,
                $referenceType,
                $referenceId,
                $notes,
                $createdBy
            );

            $unitCost = $fromStock ? $this->formatDecimal((string) $fromStock->avg_cost, self::SCALE) : '0.0000';

            $toStock = $this->addStock(
                $businessId,
                $toWarehouseId,
                $productId,
                $quantity,
                $unitCost,
                StockMovementType::TRANSFER_IN,
                $referenceType,
                $referenceId,
                $notes,
                $createdBy
            );

            return [
                'from_stock' => $fromStock,
                'to_stock' => $toStock,
                'unit_cost' => $unitCost,
            ];
        });
    }

    /**
     * Get currently available (unreserved) stock quantity in a warehouse.
     */
    public function getAvailableStock(int $warehouseId, int $productId): string
    {
        $stock = Stock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->first();

        if (! $stock) {
            return '0.0000';
        }

        return bcsub(
            $this->formatDecimal((string) $stock->quantity, self::SCALE),
            $this->formatDecimal((string) $stock->reserved_quantity, self::SCALE),
            self::SCALE
        );
    }

    /**
     * Get current Weighted Average Cost for a product in a warehouse.
     */
    public function getAverageCost(int $warehouseId, int $productId): string
    {
        $stock = Stock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->first();

        return $stock ? $this->formatDecimal((string) $stock->avg_cost, self::SCALE) : '0.0000';
    }

    private function formatDecimal(float|string $value, int $scale): string
    {
        return $this->bcRound((string) $value, $scale);
    }

    private function bcRound(string $number, int $precision): string
    {
        $negative = str_starts_with($number, '-');
        $abs = ltrim($number, '+-');
        if ($abs === '' || ! is_numeric($abs)) {
            $abs = '0';
        }

        $factor = '0.' . str_repeat('0', $precision) . '5';
        $adjusted = bcadd($abs, $factor, $precision + 2);
        $rounded = bcadd($adjusted, '0', $precision);

        if ($negative && bccomp($rounded, '0', $precision) !== 0) {
            return '-' . $rounded;
        }

        return $rounded;
    }
}
