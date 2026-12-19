<?php

namespace Modules\User\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST api/v1/auth/login. The identifier is a mobile number (any accepted BD format) or an email.
 * It is read from login_id (canonical, also used by the legacy route) or, for convenience, from
 * login, phone or email.
 */
class ApiLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (blank($this->input('login_id'))) {
            foreach (['login', 'phone', 'email'] as $alias) {
                if (is_string($this->input($alias)) && trim($this->input($alias)) !== '') {
                    $this->merge(['login_id' => trim($this->input($alias))]);
                    break;
                }
            }
        }
    }

    public function rules(): array
    {
        return [
            'login_id' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            // Accepted for compatibility with the pre-phase-12 app; BD is the only supported country.
            'country_id' => ['nullable', 'string', 'size:2'],
        ];
    }

    public function attributes(): array
    {
        return ['login_id' => __('user::validation.attributes.mobile_or_email')];
    }
}
