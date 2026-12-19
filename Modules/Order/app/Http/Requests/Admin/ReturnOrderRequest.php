<?php

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ReturnOrderRequest extends FormRequest
{
    /** Errors reopen the action modal on the order page. */
    protected $errorBag = 'orderAction';

    public function authorize(): bool
    {
        return true; // route middleware checks orders.cancel
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'restock' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['reason.required' => __('order::admin.return_reason_required')];
    }
}
