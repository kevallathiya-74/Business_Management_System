<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name', 'legal_name', 'gstin', 'pan', 'email', 'phone',
    'address_line_1', 'address_line_2', 'city', 'state', 'state_code',
    'postal_code', 'country', 'currency_code', 'currency_symbol',
    'fiscal_year_start_month', 'is_active',
])]
class Business extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'fiscal_year_start_month' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function warehouses(): HasMany
    {
        return $this->hasMany(Warehouse::class);
    }
}
