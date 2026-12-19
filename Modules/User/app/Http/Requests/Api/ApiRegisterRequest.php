<?php

namespace Modules\User\Http\Requests\Api;

use Illuminate\Validation\Rules\Password;
use Modules\User\Http\Requests\RegisterCustomerRequest;

/**
 * POST api/v1/auth/register: name, phone, password, optional email. Same rules as the storefront form
 * (the phone is normalised before the unique check), except that password_confirmation is only checked
 * when the app sends it.
 */
class ApiRegisterRequest extends RegisterCustomerRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['password'] = array_values(array_filter([
            'required',
            'string',
            $this->has('password_confirmation') ? 'confirmed' : null,
            Password::min(8),
        ]));

        return $rules;
    }
}
