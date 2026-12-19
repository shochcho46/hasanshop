<?php

namespace Modules\Cart\Support;

use App\Support\Money;
use Modules\Cart\Contracts\DeliveryQuoter;

/**
 * Fallback quoter used until the Order module binds DeliveryQuoter to DeliveryFeeService.
 *
 * Rules (settings group "delivery"): an empty cart costs nothing to deliver; when the free-delivery
 * threshold is set and the items total reaches it the fee is 0; when location-based fees are on and a
 * zone is known the zone fee applies; otherwise delivery.default_fee.
 */
class SettingsDeliveryQuoter implements DeliveryQuoter
{
    public function quote(Money $itemsTotal, ?string $zone = null): Money
    {
        if (! $itemsTotal->isPositive()) {
            return Money::zero();
        }

        $threshold = setting('delivery.free_delivery_threshold');
        if ($threshold !== null && $threshold !== '' && $itemsTotal->greaterThanOrEqual(Money::of((string) $threshold))) {
            return Money::zero();
        }

        if ((bool) setting('delivery.location_based_enabled', false) && in_array($zone, ['inside_dhaka', 'outside_dhaka'], true)) {
            return Money::from(setting("delivery.{$zone}_fee"));
        }

        return Money::from(setting('delivery.default_fee', '80.00'));
    }
}
