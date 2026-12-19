<?php

namespace Modules\Setting\Http\Requests;

class UpdateCourierSettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'courier';
    }

    protected function fieldRules(): array
    {
        return [
            'steadfast_enabled' => ['required', 'boolean'],
            'steadfast_api_key' => ['nullable', 'string', 'max:255'],
            'steadfast_secret_key' => ['nullable', 'string', 'max:255'],
            'steadfast_base_url' => ['required', 'string', 'url:https', 'max:255'],
            'pickup_name' => ['nullable', 'string', 'max:120'],
            'pickup_phone' => ['nullable', 'string', self::PHONE_REGEX],
            'pickup_address' => ['nullable', 'string', 'max:500'],
            'webhook_token' => ['nullable', 'string', 'min:16', 'max:255'],
        ];
    }
}
