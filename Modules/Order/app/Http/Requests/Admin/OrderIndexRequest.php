<?php

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;

/** Filters for the admin order list and the CSV export (ids = bulk selection). */
class OrderIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks orders.view / orders.export
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'payment_method' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/'],
            'payment_status' => ['nullable', Rule::enum(PaymentStatus::class)],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'ids' => ['nullable', 'array', 'max:1000'],
            'ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return ['to_date.after_or_equal' => __('order::admin.date_range')];
    }
}
