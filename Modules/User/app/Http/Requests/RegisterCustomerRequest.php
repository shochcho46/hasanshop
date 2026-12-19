<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\User\Rules\BdMobileNumber;
use Modules\User\Support\PhoneNormalizer;

/** Storefront registration: name, mobile and password; email optional. */
class RegisterCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('phone');

        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) && trim($this->input('email')) !== '' ? mb_strtolower(trim($this->input('email'))) : null,
            // Normalise before the unique check so "+8801..." and "01..." collide.
            'phone' => is_string($phone) ? (PhoneNormalizer::normalize($phone) ?? $phone) : $phone,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['bail', 'required', 'string', 'max:20', new BdMobileNumber, Rule::unique('users', 'phone')],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => __('user::validation.phone_required'),
            'phone.unique' => __('user::validation.phone_unique'),
            'email.unique' => __('user::validation.email_unique'),
        ];
    }

    public function attributes(): array
    {
        return ['phone' => __('user::validation.attributes.mobile_number')];
    }
}
