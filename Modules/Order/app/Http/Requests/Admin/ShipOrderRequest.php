<?php

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ShipOrderRequest extends FormRequest
{
    /** Errors reopen the action modal on the order page. */
    protected $errorBag = 'orderAction';

    public function authorize(): bool
    {
        return true; // route middleware checks orders.update
    }

    public function rules(): array
    {
        return ['note' => ['nullable', 'string', 'max:500']];
    }
}
