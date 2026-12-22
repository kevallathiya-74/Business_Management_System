<?php

namespace App\Http\Requests\Masters;

use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHsnCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => trim((string) $this->input('code')),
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
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('hsn_codes', 'code')->where('business_id', $businessId),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }
}
