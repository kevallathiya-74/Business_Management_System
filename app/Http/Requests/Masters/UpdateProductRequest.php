<?php

namespace App\Http\Requests\Masters;

use App\Enums\ProductType;
use App\Services\Barcode\BarcodeService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $format = $this->filled('barcode_format')
            ? strtoupper(trim((string) $this->input('barcode_format')))
            : BarcodeService::FORMAT_CODE_128;

        $source = $this->filled('barcode_source')
            ? strtolower(trim((string) $this->input('barcode_source')))
            : BarcodeService::SOURCE_SYSTEM;

        $barcode = $this->filled('barcode')
            ? app(BarcodeService::class)->normalize((string) $this->input('barcode'), $format)
            : null;

        $this->merge([
            'sku' => strtoupper(trim((string) $this->input('sku'))),
            'barcode_format' => $format,
            'barcode_source' => $source,
            'barcode' => $barcode !== '' ? $barcode : null,
            'track_inventory' => $this->boolean('track_inventory'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $format = (string) $this->input('barcode_format', $product->barcode_format ?? BarcodeService::FORMAT_CODE_128);
        $source = (string) $this->input('barcode_source', $product->barcode_source ?? BarcodeService::SOURCE_SYSTEM);
        $barcodeService = app(BarcodeService::class);

        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'unit_id' => ['required', 'integer', 'exists:units,id'],
            'hsn_code_id' => ['nullable', 'integer', 'exists:hsn_codes,id'],
            'gst_rate_id' => ['nullable', 'integer', 'exists:gst_rates,id'],
            'sku' => [
                'required',
                'string',
                'max:80',
                Rule::unique('products', 'sku')
                    ->where('business_id', $product->business_id)
                    ->ignore($product->id),
            ],
            'barcode_format' => ['nullable', 'string', Rule::in(BarcodeService::SUPPORTED_FORMATS)],
            'barcode_source' => ['nullable', 'string', Rule::in(BarcodeService::SUPPORTED_SOURCES)],
            'barcode' => [
                'nullable',
                'string',
                'max:80',
                Rule::unique('products', 'barcode')
                    ->where('business_id', $product->business_id)
                    ->ignore($product->id),
                function (string $attribute, mixed $value, Closure $fail) use ($barcodeService, $format, $source): void {
                    if ($value === null || $value === '') {
                        if ($source === BarcodeService::SOURCE_MANUFACTURER) {
                            $fail('Barcode is required when barcode source is manufacturer.');
                        } elseif ($format !== BarcodeService::FORMAT_CODE_128) {
                            $fail("A valid {$format} barcode is required when format is {$format}.");
                        }

                        return;
                    }

                    $error = $barcodeService->validationError((string) $value, $format);
                    if ($error !== null) {
                        $fail($error);
                    }
                },
            ],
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
