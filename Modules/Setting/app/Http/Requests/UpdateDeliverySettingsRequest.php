<?php

namespace Modules\Setting\Http\Requests;

class UpdateDeliverySettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'delivery';
    }

    protected function fieldRules(): array
    {
        $fee = ['required', 'numeric', 'min:0', 'max:100000', self::AMOUNT_REGEX];

        return [
            'default_fee' => $fee,
            'location_based_enabled' => ['required', 'boolean'],
            'inside_dhaka_fee' => $fee,
            'outside_dhaka_fee' => $fee,
            'free_delivery_threshold' => ['nullable', 'numeric', 'min:0', 'max:10000000', self::AMOUNT_REGEX],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
