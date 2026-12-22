<?php

namespace App\Http\Requests\Masters;

use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGstRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cgst_rate' => $this->input('cgst_rate', 0),
            'sgst_rate' => $this->input('sgst_rate', 0),
            'igst_rate' => $this->input('igst_rate', 0),
            'cess_rate' => $this->input('cess_rate', 0),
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
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('gst_rates', 'name')->where('business_id', $businessId),
            ],
            'cgst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'sgst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'igst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'cess_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
        ];
    }
}
