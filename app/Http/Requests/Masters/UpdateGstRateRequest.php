<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGstRateRequest extends FormRequest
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
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $gstRate = $this->route('gst_rate');

        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('gst_rates', 'name')
                    ->where('business_id', $gstRate->business_id)
                    ->ignore($gstRate->id),
            ],
            'cgst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'sgst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'igst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'cess_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
        ];
    }
}
