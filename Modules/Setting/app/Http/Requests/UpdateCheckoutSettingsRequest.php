<?php

namespace Modules\Setting\Http\Requests;

use Illuminate\Validation\Validator;

class UpdateCheckoutSettingsRequest extends SettingsFormRequest
{
    public function group(): string
    {
        return 'checkout';
    }

    protected function fieldRules(): array
    {
        return [
            'guest_checkout_enabled' => ['required', 'boolean'],
            'registration_enabled' => ['required', 'boolean'],
            'cod_enabled' => ['required', 'boolean'],
            'online_payment_enabled' => ['required', 'boolean'],
        ];
    }

    /** At least one payment method must stay enabled; use site status to close the shop. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->boolean('cod_enabled') && ! $this->boolean('online_payment_enabled')) {
                    $validator->errors()->add('cod_enabled', __('setting::settings.payment_method_required'));
                }
            },
        ];
    }
}
