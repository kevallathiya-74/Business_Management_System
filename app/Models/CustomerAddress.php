<?php

namespace App\Models;

use App\Enums\AddressType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'address_type', 'address_line_1', 'address_line_2',
    'city', 'state', 'state_code', 'postal_code', 'country', 'is_default',
])]
class CustomerAddress extends Model
{
    protected function casts(): array
    {
        return [
            'address_type' => AddressType::class,
            'is_default' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
