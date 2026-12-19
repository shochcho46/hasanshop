<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Support\CourierReply;

/** Every step a parcel went through, and how far a returning parcel has got. */
interface TrackingHistory
{
    public function trackingHistory(CourierShipment $shipment): CourierReply;

    public function returnStatus(CourierShipment $shipment): CourierReply;
}
