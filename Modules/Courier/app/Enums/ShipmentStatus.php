<?php

namespace Modules\Courier\Enums;

/**
 * Our side of a courier booking (not the courier's delivery status, which is stored as a plain string).
 *
 *   booking   → the row exists and the API call is in flight
 *   booked    → the courier accepted it (consignment id + tracking code stored)
 *   failed    → the API call failed; only this status may be retried
 *   manual    → entered by hand while the API was unavailable
 *   cancelled → the courier cancelled the consignment (the order is NOT cancelled automatically)
 */
enum ShipmentStatus: string
{
    case Booking = 'booking';
    case Booked = 'booked';
    case Failed = 'failed';
    case Manual = 'manual';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('courier::courier.status.'.$this->value);
    }

    /** Booked through the API or entered by hand: the parcel has a consignment. */
    public function hasConsignment(): bool
    {
        return in_array($this, [self::Booked, self::Manual], true);
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
