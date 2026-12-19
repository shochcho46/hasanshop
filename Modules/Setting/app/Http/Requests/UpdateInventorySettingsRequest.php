<?php

namespace Modules\Setting\Http\Requests;

class UpdateInventorySettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'inventory';
    }

    protected function fieldRules(): array
    {
        return [
            'enabled' => ['required', 'boolean'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:100000'],
            'reservation_policy' => ['required', 'in:deduct_on_order'],
        ];
    }
}
