<?php

namespace Modules\Report\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExpenseCategoryRequest extends FormRequest
{
    /** Validation errors go to their own bag so the modal can reopen with them. */
    protected $errorBag = 'expenseCategory';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'is_delivery_expense' => $this->boolean('is_delivery_expense'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
        ]);
    }

    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('expense_categories', 'name')->ignore($category?->id)],
            'is_delivery_expense' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }
}
