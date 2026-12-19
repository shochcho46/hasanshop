<?php

namespace Modules\Courier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\User\Rules\BdMobileNumber;
use Modules\User\Support\PhoneNormalizer;

/** GET ?phone= for the fraud check page (empty shows the form only). Access: permission:courier.view,admin. */
class FraudCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account' => ['nullable', 'integer'],
            'phone' => ['nullable', 'string', 'max:20', new BdMobileNumber],
        ];
    }

    public function attributes(): array
    {
        return ['phone' => __('courier::accounts.fraud.phone')];
    }

    public function phone(): ?string
    {
        $phone = $this->validated('phone');

        return is_string($phone) && trim($phone) !== '' ? (PhoneNormalizer::normalize($phone) ?? trim($phone)) : null;
    }
}
