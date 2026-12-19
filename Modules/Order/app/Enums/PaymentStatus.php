<?php

namespace Modules\Order\Enums;

/**
 * orders.payment_status. COD orders start Unpaid; online orders start Pending until the gateway
 * payment is verified server-side. Delivered never implies Paid.
 */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Refunded = 'refunded';
    case Failed = 'failed';
    case Pending = 'pending';

    /** Display label in the current locale (Bangla i18n: order::payment.status.*). */
    public function label(): string
    {
        return __('order::payment.status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'warning',
            self::PartiallyPaid => 'info',
            self::Paid => 'success',
            self::Refunded => 'secondary',
            self::Failed => 'danger',
            self::Pending => 'light',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
