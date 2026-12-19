<?php

namespace Modules\Payment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Payment\Enums\PaymentRecordStatus;

class PaymentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks payments.view
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:50'],
            'method' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9_]+$/'],
            'status' => ['nullable', Rule::enum(PaymentRecordStatus::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ];
    }
}
