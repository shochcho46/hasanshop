<?php

namespace Modules\Courier\Support;

use Modules\Courier\Models\CourierShipment;

/** Outcome of ShipmentService::bulkBook(), per order. */
final class BulkBookingResult
{
    /** @var list<CourierShipment> */
    public array $booked = [];

    /** @var array<string, string> invoice => error */
    public array $failed = [];

    /** @var array<string, string> order number => reason */
    public array $skipped = [];

    public function booked(CourierShipment $shipment): void
    {
        $this->booked[] = $shipment;
    }

    public function fail(string $invoice, string $error): void
    {
        $this->failed[$invoice] = $error;
    }

    public function skip(string $orderNumber, string $reason): void
    {
        $this->skipped[$orderNumber] = $reason;
    }

    public function bookedCount(): int
    {
        return count($this->booked);
    }
}
