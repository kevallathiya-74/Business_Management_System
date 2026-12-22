<?php

namespace App\Http\Requests\Masters;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'allow_decimal' => $this->boolean('allow_decimal'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    public function rules(): array
    {
        $unit = $this->route('unit');

        return [
            'name' => ['required', 'string', 'max:80'],
            'short_name' => [
                'required',
                'string',
                'max:20',
                Rule::unique('units', 'short_name')
                    ->where('business_id', $unit->business_id)
                    ->ignore($unit->id),
            ],
            'allow_decimal' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
