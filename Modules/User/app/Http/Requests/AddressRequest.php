<?php

namespace Modules\User\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\User\Models\CustomerAddress;
use Modules\User\Rules\BdMobileNumber;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_default' => $this->boolean('is_default'),
        ]);
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', Rule::in(CustomerAddress::LABELS)],
            'recipient_name' => ['required', 'string', 'min:2', 'max:255'],
            'phone' => ['required', 'string', 'max:20', new BdMobileNumber],
            'address_line' => ['required', 'string', 'min:5', 'max:1000'],
            'area' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:120'],
            'zone' => ['nullable', 'string', Rule::in(array_keys(CustomerAddress::ZONES))],
            'is_default' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'recipient_name' => __('user::validation.attributes.recipient_name'),
            'phone' => __('user::validation.attributes.mobile_number'),
            'address_line' => __('user::validation.attributes.address'),
        ];
    }
}
