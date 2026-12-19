<?php

namespace Modules\Payment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordCollectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks payments.collect
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'paid_at' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_numeric($this->input('amount')) || is_string($this->input('amount'))) {
            $this->merge(['amount' => trim((string) $this->input('amount'))]);
        }
    }

    public function messages(): array
    {
        return [
            'amount.regex' => __('payment::payment.messages.amount_format'),
            'paid_at.before_or_equal' => __('payment::payment.messages.date_future'),
        ];
    }
}
