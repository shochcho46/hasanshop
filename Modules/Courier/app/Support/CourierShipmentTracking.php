<?php

namespace Modules\Courier\Support;

use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Models\CourierShipment;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Models\Order;

/** Courier block for the public tracking page / API: only booked (or manually entered) consignments. */
class CourierShipmentTracking implements ShipmentTrackingProvider
{
    public function forOrder(Order $order): ?array
    {
        /** @var CourierShipment|null $shipment */
        $shipment = CourierShipment::query()
            ->where('order_id', $order->id)
            ->whereIn('status', [ShipmentStatus::Booked->value, ShipmentStatus::Manual->value])
            ->latest('id')
            ->first();

        if ($shipment === null) {
            return null;
        }

        return [
            'provider' => $shipment->providerLabel(),
            'tracking_code' => $shipment->tracking_code,
            'status' => $shipment->courier_status !== null ? $shipment->courierStatusLabel() : null,
            'tracking_url' => $shipment->trackingUrl(),
        ];
    }
}
