<?php

namespace Modules\Courier\Contracts;

use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Support\BookingResult;
use Modules\Courier\Support\StatusResult;
use Modules\Order\Models\Order;

/**
 * A courier integration (a "driver"). Optional features are separate interfaces in
 * Contracts\Capabilities; the admin shows a feature only when the driver implements it.
 * Providers never throw for an API-level failure: they return a failed
 * result with a friendly message. Credentials must never appear in results, logs or stored payloads.
 */
interface CourierProvider
{
    /** Stable id stored on courier_shipments.provider, e.g. "steadfast". */
    public function id(): string;

    public function label(): string;

    /** The saved courier account this instance uses, or null for the legacy Settings credentials. */
    public function account(): ?CourierAccount;

    /** Switched on in Settings. */
    public function isEnabled(): bool;

    /** All required credentials are saved. */
    public function isConfigured(): bool;

    /**
     * Book a parcel for the order.
     *
     * @param  array{invoice: string, recipient_name: string, recipient_phone: string, recipient_address: string, cod_amount: string, note: ?string}  $data
     *                                                                                                                                                       The validated booking fields (ShipmentService builds them from the order snapshot and the admin's overrides).
     */
    public function book(Order $order, array $data): BookingResult;

    /** The courier's current delivery status for a booked shipment. */
    public function status(CourierShipment $shipment): StatusResult;

    /** True when the saved credentials are accepted by the courier. */
    public function testConnection(): bool;
}
