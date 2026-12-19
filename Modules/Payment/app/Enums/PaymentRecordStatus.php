<?php

namespace Modules\Payment\Enums;

/**
 * payments.status. (orders.payment_status is Modules\Order\Enums\PaymentStatus.)
 */
enum PaymentRecordStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return __('payment::payment.record_status.'.$this->value);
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
