<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;

abstract class PartyRequest extends FormRequest
{
    public const GSTIN_REGEX = '/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $gstin = $this->filled('gstin') ? strtoupper(trim((string) $this->input('gstin'))) : null;
        $pan = $this->filled('pan') ? strtoupper(trim((string) $this->input('pan'))) : null;

        $this->merge([
            'gstin' => $gstin,
            'pan' => $pan,
            'is_active' => $this->boolean('is_active', $this->isMethod('POST')),
            'same_as_billing' => $this->boolean('same_as_billing'),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'gstin' => ['nullable', 'string', 'size:15', 'regex:' . self::GSTIN_REGEX],
            'pan' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],

            'same_as_billing' => ['boolean'],

            'billing_address_line_1' => ['nullable', 'required_with:billing_city,billing_state,billing_state_code,billing_postal_code', 'string', 'max:255'],
            'billing_address_line_2' => ['nullable', 'string', 'max:255'],
            'billing_city' => ['nullable', 'required_with:billing_address_line_1', 'string', 'max:100'],
            'billing_state' => ['nullable', 'required_with:billing_address_line_1', 'string', 'max:100'],
            'billing_state_code' => ['nullable', 'string', 'max:10'],
            'billing_postal_code' => ['nullable', 'string', 'max:20'],
            'billing_country' => ['nullable', 'string', 'max:100'],

            'shipping_address_line_1' => ['nullable', 'required_with:shipping_city,shipping_state,shipping_state_code,shipping_postal_code', 'string', 'max:255'],
            'shipping_address_line_2' => ['nullable', 'string', 'max:255'],
            'shipping_city' => ['nullable', 'required_with:shipping_address_line_1', 'string', 'max:100'],
            'shipping_state' => ['nullable', 'required_with:shipping_address_line_1', 'string', 'max:100'],
            'shipping_state_code' => ['nullable', 'string', 'max:10'],
            'shipping_postal_code' => ['nullable', 'string', 'max:20'],
            'shipping_country' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'gstin.regex' => 'The GSTIN must be a valid 15-character Indian GSTIN (e.g. 24AAACC1206D1ZM).',
            'gstin.size' => 'The GSTIN must be exactly 15 characters.',
        ];
    }
}
