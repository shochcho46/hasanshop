<?php

namespace Modules\Order\Enums;

/**
 * Order lifecycle (CLAUDE.md §7). Transitions are enforced only by OrderStateMachine.
 *
 *   pending   → confirmed | cancelled
 *   confirmed → shipped   | cancelled
 *   shipped   → delivered | returned
 *   delivered → returned
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    /** Display label in the current locale (Bangla i18n: order::status.*). The value stays the DB value. */
    public function label(): string
    {
        return __('order::status.'.$this->value);
    }

    /** Bootstrap contextual colour for badges. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Shipped => 'primary',
            self::Delivered => 'success',
            self::Cancelled => 'secondary',
            self::Returned => 'danger',
        };
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered, self::Returned],
            self::Delivered => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    /** The orders.* timestamp column set when an order enters this status (null for pending). */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Pending => null,
            self::Confirmed => 'confirmed_at',
            self::Shipped => 'shipped_at',
            self::Delivered => 'delivered_at',
            self::Cancelled => 'cancelled_at',
            self::Returned => 'returned_at',
        };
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
