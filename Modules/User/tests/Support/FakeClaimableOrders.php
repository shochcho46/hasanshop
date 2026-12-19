<?php

namespace Modules\User\Tests\Support;

use App\Models\User;
use Modules\User\Contracts\ClaimableOrders;

/** In-memory guest orders keyed by phone, for testing GuestOrderClaimService without the Order module. */
class FakeClaimableOrders implements ClaimableOrders
{
    /** @var array<int, array{phone:string, customer_id:?int}> */
    public array $orders = [];

    public int $attachCalls = 0;

    public function addGuestOrder(string $phone): void
    {
        $this->orders[] = ['phone' => $phone, 'customer_id' => null];
    }

    public function countGuestOrdersForPhone(string $phone): int
    {
        return count(array_filter($this->orders, fn ($o) => $o['customer_id'] === null && $o['phone'] === $phone));
    }

    public function attachGuestOrdersToCustomer(User $user, string $phone): int
    {
        $this->attachCalls++;
        $attached = 0;

        foreach ($this->orders as &$order) {
            if ($order['customer_id'] === null && $order['phone'] === $phone) {
                $order['customer_id'] = $user->getKey();
                $attached++;
            }
        }

        return $attached;
    }
}
