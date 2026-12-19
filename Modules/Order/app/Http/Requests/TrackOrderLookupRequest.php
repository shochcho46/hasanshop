<?php

namespace Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Public tracking lookup: both the order number and the phone must match. */
class TrackOrderLookupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_number' => ['required', 'string', 'max:32'],
            'phone' => ['required', 'string', 'max:20'],
        ];
    }

    public function attributes(): array
    {
        return ['phone' => __('order::track.attributes.phone'), 'order_number' => __('order::track.attributes.order_number')];
    }
}
