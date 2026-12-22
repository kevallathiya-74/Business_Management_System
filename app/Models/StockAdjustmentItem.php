<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'stock_adjustment_id', 'product_id', 'quantity_before',
    'quantity_change', 'quantity_after', 'unit_cost', 'notes',
])]
class StockAdjustmentItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantity_before' => 'decimal:4',
            'quantity_change' => 'decimal:4',
            'quantity_after' => 'decimal:4',
            'unit_cost' => 'decimal:4',
        ];
    }

    public function stockAdjustment(): BelongsTo
    {
        return $this->belongsTo(StockAdjustment::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
