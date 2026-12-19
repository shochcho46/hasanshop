<?php

namespace Modules\Report\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Report\Models\Expense;

class ExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks expenses.create / expenses.edit
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('amount'))) {
            $this->merge(['amount' => str_replace([',', ' ', '৳'], '', $this->input('amount'))]);
        }
    }

    public function rules(): array
    {
        /** @var ?Expense $expense */
        $expense = $this->route('expense');

        return [
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where(function ($q) use ($expense) {
                // Inactive categories cannot be picked for new expenses; an existing expense may keep its own.
                $q->where(fn ($w) => $w->where('is_active', true)->when($expense, fn ($e) => $e->orWhere('id', $expense->expense_category_id)));
            })],
            'title' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'expense_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'mimetypes:'.implode(',', Expense::ATTACHMENT_MIMES), 'max:'.Expense::ATTACHMENT_MAX_KB],
            'remove_attachment' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.regex' => __('report::expenses.validation.amount_format'),
            'amount.not_regex' => __('report::expenses.validation.amount_positive'),
            'expense_date.before_or_equal' => __('report::expenses.validation.date_future'),
            'attachment.max' => __('report::expenses.validation.attachment_size'),
            'expense_category_id.exists' => __('report::expenses.validation.category_active'),
        ];
    }

    public function attributes(): array
    {
        return ['expense_category_id' => __('report::expenses.attributes.category'), 'expense_date' => __('report::expenses.attributes.date')];
    }

    /** @return array{expense_category_id: int, title: string, amount: string, expense_date: string, description: ?string} */
    public function expenseData(): array
    {
        return $this->safe()->only(['expense_category_id', 'title', 'amount', 'expense_date', 'description']) + ['description' => null];
    }
}
