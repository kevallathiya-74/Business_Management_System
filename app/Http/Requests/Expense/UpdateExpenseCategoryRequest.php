<?php

namespace App\Http\Requests\Expense;

use App\Models\Business;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateExpenseCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('expenses.edit') ?? false;
    }

    public function rules(): array
    {
        $businessId = (int) (session('active_business_id')
            ?? $this->user()?->branches()->value('branches.business_id')
            ?? Business::query()->value('id')
            ?? 1);

        $category = $this->route('expense_category');

        return [
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('expense_categories', 'name')
                    ->where('business_id', $businessId)
                    ->ignore($category?->id),
            ],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
