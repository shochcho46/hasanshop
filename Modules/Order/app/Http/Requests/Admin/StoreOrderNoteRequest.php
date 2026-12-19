<?php

namespace Modules\Order\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware checks orders.update
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:2000', 'not_regex:/^\s*$/']];
    }

    public function messages(): array
    {
        return ['body.required' => __('order::admin.note_required')];
    }
}
