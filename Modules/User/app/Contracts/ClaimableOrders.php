<?php

namespace Modules\User\Contracts;

use App\Models\User;

/**
 * The Order module implements this (phase 05) and binds it in its service provider:
 *
 *     $this->app->bind(ClaimableOrders::class, EloquentClaimableOrders::class);
 *
 * Until then Modules\User\Support\NullClaimableOrders is bound (it finds and claims nothing).
 * Callers must only ever reach it through GuestOrderClaimService, which requires a verified phone.
 */
interface ClaimableOrders
{
    /** Number of guest orders (customer_id IS NULL) whose customer_phone equals $phone. */
    public function countGuestOrdersForPhone(string $phone): int;

    /**
     * Attach guest orders (customer_id IS NULL AND customer_phone = $phone) to $user.
     * Must be idempotent and must never touch orders that already belong to a customer.
     *
     * @return int the number of orders attached
     */
    public function attachGuestOrdersToCustomer(User $user, string $phone): int;
}
