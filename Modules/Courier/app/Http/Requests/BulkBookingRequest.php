<?php

namespace Modules\Courier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Courier\Steadfast\SteadfastProvider;

/** The orders ticked on the bulk booking page. Access: permission:courier.book,admin. */
class BulkBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account' => ['nullable', 'integer'],
            'orders' => ['required', 'array', 'min:1', 'max:'.SteadfastProvider::BULK_LIMIT],
            'orders.*' => ['integer', 'distinct', 'exists:orders,id'],
            'mark_shipped' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['orders.required' => __('courier::accounts.flash.bulk_none'), 'orders.min' => __('courier::accounts.flash.bulk_none')];
    }

    /** @return list<int> */
    public function orderIds(): array
    {
        return array_values(array_map('intval', $this->validated('orders')));
    }
}
