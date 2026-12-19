<?php

namespace Modules\Order\Support;

use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Models\Order;

/** Bound until a courier module provides shipment data: orders have no courier tracking to show. */
class NoShipmentTracking implements ShipmentTrackingProvider
{
    public function forOrder(Order $order): ?array
    {
        return null;
    }
}
