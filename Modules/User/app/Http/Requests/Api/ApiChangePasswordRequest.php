<?php

namespace Modules\User\Http\Requests\Api;

use Modules\User\Http\Requests\ChangePasswordRequest;

/** PUT api/v1/profile/password: the current password is checked against the api guard's user. */
class ApiChangePasswordRequest extends ChangePasswordRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['current_password'] = ['required', 'string', 'current_password:api'];

        return $rules;
    }
}
