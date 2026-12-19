<?php

namespace Modules\Setting\Http\Requests;

class UpdateNotificationSettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'notification';
    }

    protected function fieldRules(): array
    {
        return [
            'order_confirmation_sms' => ['required', 'boolean'],
            'order_status_sms' => ['required', 'boolean'],
            'admin_new_order_email' => ['required', 'boolean'],
            'admin_notify_email' => ['nullable', 'required_if_accepted:admin_new_order_email', 'string', 'email', 'max:150'],
        ];
    }
}
