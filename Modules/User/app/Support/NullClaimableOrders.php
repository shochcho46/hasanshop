<?php

namespace Modules\User\Support;

use App\Models\User;
use Modules\User\Contracts\ClaimableOrders;

/** Used until the Order module binds a real ClaimableOrders implementation: there are no orders to claim. */
class NullClaimableOrders implements ClaimableOrders
{
    public function countGuestOrdersForPhone(string $phone): int
    {
        return 0;
    }

    public function attachGuestOrdersToCustomer(User $user, string $phone): int
    {
        return 0;
    }
}
