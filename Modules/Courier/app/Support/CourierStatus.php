<?php

namespace Modules\Courier\Support;

use Illuminate\Support\Str;

/**
 * Steadfast delivery statuses. Kept as strings (not an enum) because the courier may add new ones:
 * unknown values are stored and shown as-is, never rejected.
 */
final class CourierStatus
{
    public const PENDING = 'pending';

    public const DELIVERED_APPROVAL_PENDING = 'delivered_approval_pending';

    public const PARTIAL_DELIVERED_APPROVAL_PENDING = 'partial_delivered_approval_pending';

    public const CANCELLED_APPROVAL_PENDING = 'cancelled_approval_pending';

    public const UNKNOWN_APPROVAL_PENDING = 'unknown_approval_pending';

    public const DELIVERED = 'delivered';

    public const PARTIAL_DELIVERED = 'partial_delivered';

    public const CANCELLED = 'cancelled';

    public const HOLD = 'hold';

    public const IN_REVIEW = 'in_review';

    public const UNKNOWN = 'unknown';

    /** Lost, damaged or off the normal path: the admin must contact the courier. */
    public const EXCEPTIONAL = 'exceptional';

    /** Return statuses (only from status_with_return_status_by_cid, for parcels that did not fully arrive). */
    public const RETURN_STATUSES = [
        'partial_delivered_return_proccessing',
        'partial_delivered_return_rider_assigned',
        'partial_delivered_return_received',
        'cancelled_return_proccessing',
        'cancelled_return_rider_assigned',
        'cancelled_return_received',
    ];

    /** @var array<string, string> English labels; label() translates through courier::courier.courier_status. */
    public const LABELS = [
        self::PENDING => 'Pending',
        self::DELIVERED_APPROVAL_PENDING => 'Delivered (approval pending)',
        self::PARTIAL_DELIVERED_APPROVAL_PENDING => 'Partially delivered (approval pending)',
        self::CANCELLED_APPROVAL_PENDING => 'Cancelled (approval pending)',
        self::UNKNOWN_APPROVAL_PENDING => 'Unknown (approval pending)',
        self::DELIVERED => 'Delivered',
        self::PARTIAL_DELIVERED => 'Partially delivered',
        self::CANCELLED => 'Cancelled',
        self::HOLD => 'On hold',
        self::IN_REVIEW => 'In review',
        self::UNKNOWN => 'Unknown',
        self::EXCEPTIONAL => 'Exceptional',
        'partial_delivered_return_proccessing' => 'Part delivered, rest being prepared for return',
        'partial_delivered_return_rider_assigned' => 'Part delivered, rider bringing the rest back',
        'partial_delivered_return_received' => 'Part delivered, rest returned',
        'cancelled_return_proccessing' => 'Cancelled, being prepared for return',
        'cancelled_return_rider_assigned' => 'Cancelled, rider bringing it back',
        'cancelled_return_received' => 'Cancelled, returned to you',
    ];

    /** Statuses after which the courier will not change the parcel any more. */
    public const FINAL = [self::DELIVERED, self::PARTIAL_DELIVERED, self::CANCELLED];

    /** Lower-case, trimmed, max 50 characters (the column size). Null for empty input. */
    public static function normalize(mixed $status): ?string
    {
        if (! is_scalar($status)) {
            return null;
        }

        $value = Str::of((string) $status)->trim()->lower()->replace([' ', '-'], '_')->limit(50, '')->toString();

        return $value === '' ? null : $value;
    }

    public static function label(?string $status): string
    {
        if ($status === null || $status === '') {
            return '—';
        }

        return isset(self::LABELS[$status]) ? __('courier::courier.courier_status.'.$status) : Str::headline($status);
    }

    /** @return array<string, string> value => label in the current language (for selects). */
    public static function options(): array
    {
        $options = [];
        foreach (array_keys(self::LABELS) as $value) {
            $options[$value] = self::label($value);
        }

        return $options;
    }

    public static function isFinal(?string $status): bool
    {
        return in_array($status, self::FINAL, true);
    }

    public static function isDelivered(?string $status): bool
    {
        return in_array($status, [self::DELIVERED, self::PARTIAL_DELIVERED], true);
    }

    /** Bootstrap colour for badges. */
    public static function color(?string $status): string
    {
        return match (true) {
            self::isDelivered($status) => 'success',
            $status === self::CANCELLED, $status === self::EXCEPTIONAL => 'danger',
            str_ends_with((string) $status, '_return_received') => 'secondary',
            str_contains((string) $status, '_return_') => 'warning',
            $status === self::HOLD, str_ends_with((string) $status, '_approval_pending') => 'warning',
            $status === self::PENDING, $status === self::IN_REVIEW => 'info',
            default => 'secondary',
        };
    }
}
