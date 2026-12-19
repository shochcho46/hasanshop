<?php

namespace Modules\Order\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Order\Models\Order;
use Modules\User\Contracts\ClaimableOrders;
use Modules\User\Support\PhoneNormalizer;

/**
 * Links guest orders to a customer. Only reached through GuestOrderClaimService, which requires a
 * verified phone. Only orders with customer_id IS NULL and the exact normalised phone are touched,
 * so it is idempotent and never moves another customer's order.
 */
class EloquentClaimableOrders implements ClaimableOrders
{
    public function countGuestOrdersForPhone(string $phone): int
    {
        $normalized = PhoneNormalizer::normalize($phone);

        return $normalized === null ? 0 : $this->guestOrders($normalized)->count();
    }

    public function attachGuestOrdersToCustomer(User $user, string $phone): int
    {
        $normalized = PhoneNormalizer::normalize($phone);

        if ($normalized === null) {
            return 0;
        }

        return DB::transaction(fn () => $this->guestOrders($normalized)->update(['customer_id' => $user->id]));
    }

    private function guestOrders(string $phone)
    {
        return Order::query()->whereNull('customer_id')->where('customer_phone', $phone);
    }
}
