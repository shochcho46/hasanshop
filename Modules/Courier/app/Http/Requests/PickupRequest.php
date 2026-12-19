<?php

namespace Modules\Courier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Pickup request form. Access: permission:courier.book,admin. */
class PickupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account' => ['nullable', 'integer'],
            'pickup_name' => ['nullable', 'string', 'max:100'],
            'pickup_phone' => ['nullable', 'string', 'max:20'],
            'pickup_address' => ['required', 'string', 'max:250'],
            'note' => ['nullable', 'string', 'max:300'],
        ];
    }

    public function attributes(): array
    {
        return [
            'pickup_name' => __('courier::accounts.form.pickup_name'),
            'pickup_phone' => __('courier::accounts.form.pickup_phone'),
            'pickup_address' => __('courier::accounts.form.pickup_address'),
            'note' => __('courier::accounts.pickups.note'),
        ];
    }

    /** @return array<string, string> */
    public function pickupData(): array
    {
        return array_map(fn ($v) => trim((string) $v), array_filter(
            $this->safe()->only(['pickup_name', 'pickup_phone', 'pickup_address', 'note']),
            fn ($v) => $v !== null && trim((string) $v) !== '',
        ));
    }
}
