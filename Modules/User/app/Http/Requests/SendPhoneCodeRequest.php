<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\User\Rules\BdMobileNumber;

/** Request an OTP for the account's phone, or for a new phone when changing it. */
class SendPhoneCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'new_phone' => ['nullable', 'string', 'max:20', new BdMobileNumber],
        ];
    }

    public function attributes(): array
    {
        return ['new_phone' => __('user::validation.attributes.new_mobile_number')];
    }
}
