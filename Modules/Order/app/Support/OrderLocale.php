<?php

namespace Modules\Order\Support;

use App\Support\Localization;
use Modules\Order\Models\Order;
use Throwable;

/**
 * Bangla i18n: which language to use for texts sent about an order outside a web request (SMS, e-mail).
 * Orders do not store the visitor's language, so a registered customer's saved language is used, and
 * guests get the shop's default language (Settings > General > Default language).
 */
final class OrderLocale
{
    public static function forCustomer(Order $order): string
    {
        try {
            $locale = $order->customer?->preferredLocale();
        } catch (Throwable) {
            $locale = null;
        }

        return $locale !== null && Localization::isSupported($locale) ? $locale : self::shopDefault();
    }

    public static function shopDefault(): string
    {
        try {
            return Localization::default();
        } catch (Throwable) {
            return (string) config('app.locale', 'en');
        }
    }
}
