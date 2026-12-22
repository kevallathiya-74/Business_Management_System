<?php

namespace App\Http\Requests\Masters;

use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'allow_decimal' => $this->boolean('allow_decimal', true),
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
            'name' => ['required', 'string', 'max:80'],
            'short_name' => [
                'required',
                'string',
                'max:20',
                Rule::unique('units', 'short_name')->where('business_id', $businessId),
            ],
            'allow_decimal' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
