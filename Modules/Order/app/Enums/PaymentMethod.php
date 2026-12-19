<?php

namespace Modules\Order\Enums;

/**
 * The payment method ids known to the Order module. orders.payment_method is a plain string column
 * (not cast to this enum) so the Payment module (phase 06) can register more ids later; use
 * PaymentMethod::labelFor() for display.
 */
enum PaymentMethod: string
{
    case Cod = 'cod';
    case Online = 'online';

    public function label(): string
    {
        // Bangla i18n: order::payment.method.*
        return __('order::payment.method.'.$this->value);
    }

    public static function labelFor(?string $method): string
    {
        if ($method === null || $method === '') {
            return '-';
        }

        return self::tryFrom($method)?->label() ?? ucfirst(str_replace('_', ' ', $method));
    }
}
