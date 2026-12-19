<?php

namespace Modules\Setting\Http\Requests;

class UpdatePaymentSettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'payment';
    }

    protected function fieldRules(): array
    {
        return [
            'gateway' => ['nullable', 'in:sslcommerz'],
            'sslcommerz_store_id' => ['nullable', 'string', 'max:191'],
            'sslcommerz_store_password' => ['nullable', 'string', 'max:191'],
            'sandbox' => ['required', 'boolean'],
        ];
    }
}
