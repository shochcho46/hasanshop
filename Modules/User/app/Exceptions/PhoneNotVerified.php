<?php

namespace Modules\User\Exceptions;

use RuntimeException;

/** Thrown when an action that proves phone ownership (claiming guest orders) runs for an unverified phone. */
class PhoneNotVerified extends RuntimeException
{
    public static function forClaim(): self
    {
        return new self(__('user::account.flash.verify_before_claim'));
    }
}
