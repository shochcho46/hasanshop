<?php

namespace Modules\User\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Modules\User\Support\PhoneNormalizer;

/** A valid Bangladeshi mobile number (anything PhoneNormalizer can turn into 01XXXXXXXXX). */
class BdMobileNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! PhoneNormalizer::isValid($value)) {
            $fail(__('user::validation.bd_mobile'));
        }
    }
}
