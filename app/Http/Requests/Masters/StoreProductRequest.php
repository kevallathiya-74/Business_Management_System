<?php

namespace App\Http\Requests\Masters;

use App\Enums\ProductType;
use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            'barcode' => $this->filled('barcode') ? trim((string) $this->input('barcode')) : null,
            'track_inventory' => $this->boolean('track_inventory', true),
            'is_active' => $this->boolean('is_active', true),
        ]);
    }

    public function rules(): array
    {
        $businessId = session('active_business_id')
            ?? $this->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1;

        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'hsn_code_id' => ['nullable', 'integer', 'exists:hsn_codes,id'],
            'gst_rate_id' => ['nullable', 'integer', 'exists:gst_rates,id'],
            'sku' => [
                'required',
                'string',
                'max:80',
                Rule::unique('products', 'sku')->where('business_id', $businessId),
            ],
            'barcode' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'product_type' => ['required', Rule::enum(ProductType::class)],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'mrp' => ['nullable', 'numeric', 'min:0'],
            'reorder_level' => ['required', 'numeric', 'min:0'],
            'track_inventory' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
