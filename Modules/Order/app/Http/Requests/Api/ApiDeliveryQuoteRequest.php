<?php

namespace Modules\Order\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Order\Models\Order;

/** GET api/v1/delivery/quote?items_total=1500.00&zone=inside_dhaka */
class ApiDeliveryQuoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items_total' => ['required', 'numeric', 'min:0', 'max:99999999', 'decimal:0,2'],
            'zone' => ['nullable', 'string', Rule::in(array_keys(Order::ZONES))],
        ];
    }
}
