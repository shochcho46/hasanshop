<?php

namespace Modules\Courier\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Courier\Enums\StatusLogSource;
use Modules\Courier\Models\CourierShipment;

/** The courier reported a new delivery status for a shipment (API sync, webhook or manual entry). */
class ShipmentStatusUpdated implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly CourierShipment $shipment,
        public readonly ?string $previousStatus,
        public readonly ?string $status,
        public readonly StatusLogSource $source,
    ) {}
}
