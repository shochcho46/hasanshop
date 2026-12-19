<?php

namespace Modules\Cart\Contracts;

use App\Support\Money;

/**
 * Quotes the delivery fee shown in the cart summary.
 *
 * The Cart module binds Modules\Cart\Support\SettingsDeliveryQuoter with bindIf(). The Order module
 * (phase 05) must bind() its own implementation backed by DeliveryFeeService::quote(), so the cart and
 * checkout always agree. The cart quote is an estimate; the fee stored on the order is the one checkout
 * computes with the real delivery zone.
 */
interface DeliveryQuoter
{
    /**
     * @param  Money  $itemsTotal  Σ selling price × qty of the cart lines (what the customer pays for goods)
     * @param  string|null  $zone  inside_dhaka | outside_dhaka, or null when unknown (the cart never knows it)
     */
    public function quote(Money $itemsTotal, ?string $zone = null): Money;
}
