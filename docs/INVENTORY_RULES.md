# Inventory & Costing Rules

Implemented in `App\Services\Inventory\StockService` using PHP `bcmath` (`SCALE = 4`, `CALC_SCALE = 8`) inside `DB::transaction()` with `lockForUpdate()` row-level locking.

---

## 1. Tracked vs Non-Tracked Products

- Before any stock mutation, `StockService` loads the `Product`.
- If `$product->track_inventory === false`, `addStock()` and `deductStock()` return `null` without creating `stocks` or `stock_movements` rows.

---

## 2. Weighted Average Cost (WAC) on Inbound Stock (`addStock`)

When inbound stock (`quantity > 0`, `unitCost >= 0`) is added to a warehouse:

1. Locks the `(warehouse_id, product_id)` row in `stocks` via `lockForUpdate()` (creating it with `0.0000` if absent).
2. Recalculates `avg_cost`:
    - If `currentQty <= 0`: `newAvgCost = inboundUnitCost`
    - Else:
        ```
        existingValue = currentQty * currentAvgCost
        inboundValue  = inboundQty * inboundUnitCost
        newAvgCost    = round((existingValue + inboundValue) / (currentQty + inboundQty), 4)
        ```
3. Updates `stocks.quantity = currentQty + inboundQty` and `stocks.avg_cost = newAvgCost`.
4. Appends a positive `stock_movements` row.

---

## 3. Negative Stock Prevention on Outbound Stock (`deductStock`)

1. Locks the `(warehouse_id, product_id)` row in `stocks` via `lockForUpdate()`.
2. Computes `availableQty = currentQty - reservedQty`.
3. If no stock record exists or `availableQty < requestedQty`, throws `\RuntimeException` (`Insufficient stock for <Product> (<SKU>)...`), rolling back the surrounding transaction.
4. Deducts `stocks.quantity = currentQty - requestedQty` (leaving `avg_cost` unchanged).
5. Appends an immutable `stock_movements` row with negative `quantity` (`'-' . $qtyStr`) and `unit_cost` (defaulting to current `avg_cost`).

---

## 4. Inter-Warehouse Transfers (`transferStock`)

- Rejects `fromWarehouseId === toWarehouseId` with `\InvalidArgumentException`.
- Runs atomically in a single `DB::transaction()`:
    1. Calls `deductStock(..., StockMovementType::TRANSFER_OUT)` on the source warehouse.
    2. Reads the source warehouse's `avg_cost`.
    3. Calls `addStock(..., $unitCost, StockMovementType::TRANSFER_IN)` on the destination warehouse so cost basis transfers cleanly.
