<?php

namespace Modules\Order\Contracts;

use Modules\Order\Models\Order;

/**
 * Courier tracking details for the public tracking page. The Order module binds
 * Modules\Order\Support\NoShipmentTracking (no courier module yet: nothing to show); the Courier module
 * (phase 07) binds its own implementation.
 */
interface ShipmentTrackingProvider
{
    /**
     * @return array{provider: string, tracking_code: ?string, status: ?string, tracking_url: ?string}|null
     */
    public function forOrder(Order $order): ?array;
}
