<?php

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Confirm a pending order; the delivery fee may be overridden (the server recomputes the total). */
class ConfirmOrderRequest extends FormRequest
{
    /** Errors reopen the action modal on the order page. */
    protected $errorBag = 'orderAction';

    public function authorize(): bool
    {
        return true; // route middleware checks orders.update
    }

    public function rules(): array
    {
        return [
            'delivery_fee' => ['required', 'string', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_scalar($this->input('delivery_fee'))) {
            $this->merge(['delivery_fee' => trim((string) $this->input('delivery_fee'))]);
        }
    }

    public function messages(): array
    {
        return ['delivery_fee.regex' => __('order::admin.fee_format')];
    }
}
