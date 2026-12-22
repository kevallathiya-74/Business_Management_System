<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'business_id', 'branch_id', 'customer_id', 'sales_return_id', 'sales_invoice_id',
    'credit_note_number', 'credit_note_date', 'status',
    'subtotal', 'total_tax', 'total_amount', 'reason', 'notes', 'created_by',
])]
class SalesCreditNote extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'credit_note_date' => 'date',
            'status' => DocumentStatus::class,
            'subtotal' => 'decimal:2',
            'total_tax' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function salesReturn(): BelongsTo
    {
        return $this->belongsTo(SalesReturn::class);
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(SalesInvoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
