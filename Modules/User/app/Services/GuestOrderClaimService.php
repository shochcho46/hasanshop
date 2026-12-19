<?php

namespace Modules\User\Services;

use App\Models\User;
use Modules\User\Contracts\ClaimableOrders;
use Modules\User\Exceptions\PhoneNotVerified;
use Modules\User\Support\PhoneNormalizer;

/**
 * Links orders placed as a guest to a customer account, but ONLY after the customer proved
 * ownership of the phone number with an OTP (users.phone_verified_at). Knowing a mobile number
 * alone never exposes or attaches orders; registration never calls this.
 */
class GuestOrderClaimService
{
    public function __construct(private readonly ClaimableOrders $orders) {}

    public function canClaim(User $user): bool
    {
        return $user->phone_verified_at !== null && PhoneNormalizer::normalize($user->phone) !== null;
    }

    /** Guest orders waiting to be linked; always 0 for an unverified phone (no information leak). */
    public function claimableCount(User $user): int
    {
        if (! $this->canClaim($user)) {
            return 0;
        }

        return $this->orders->countGuestOrdersForPhone(PhoneNormalizer::normalize($user->phone));
    }

    /**
     * @return int number of orders attached
     *
     * @throws PhoneNotVerified
     */
    public function claimGuestOrders(User $user): int
    {
        if (! $this->canClaim($user)) {
            throw PhoneNotVerified::forClaim();
        }

        return $this->orders->attachGuestOrdersToCustomer($user, PhoneNormalizer::normalize($user->phone));
    }
}
