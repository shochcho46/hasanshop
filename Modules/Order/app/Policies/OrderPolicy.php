<?php

namespace Modules\Order\Policies;

use App\Models\User;
use Modules\Order\Models\Order;

/**
 * Storefront customers (guard web / api): only the owner may see an order. Admin access is governed by
 * the orders.* permissions on the admin routes (phase 08), not by this policy.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->customer_id !== null && $order->customer_id === $user->id;
    }
}
