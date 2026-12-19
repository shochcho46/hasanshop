<?php

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Mark delivered; for COD the admin may record the cash collected in the same step. */
class DeliverOrderRequest extends FormRequest
{
    /** Errors reopen the action modal on the order page. */
    protected $errorBag = 'orderAction';

    public function authorize(): bool
    {
        return true; // route middleware checks orders.update (collecting cash also needs payments.collect)
    }

    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:500'],
            'collect_payment' => ['nullable', 'boolean'],
            'amount' => ['exclude_unless:collect_payment,1,true', 'required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'paid_at' => ['exclude_unless:collect_payment,1,true', 'required', 'date', 'before_or_equal:today'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_scalar($this->input('amount'))) {
            $this->merge(['amount' => trim((string) $this->input('amount'))]);
        }
    }

    public function messages(): array
    {
        return [
            'amount.regex' => __('order::admin.amount_format'),
            'paid_at.before_or_equal' => __('order::admin.paid_at_future'),
        ];
    }

    public function wantsCollection(): bool
    {
        return $this->boolean('collect_payment');
    }
}
