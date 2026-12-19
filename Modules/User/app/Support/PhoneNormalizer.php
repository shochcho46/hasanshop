<?php

declare(strict_types=1);

namespace Modules\User\Support;

/**
 * The one place that turns a Bangladeshi mobile number into its canonical stored form:
 * 11 digits, "01XXXXXXXXX" (operator digit 3-9).
 *
 * Accepts "01712345678", "+8801712345678", "8801712345678", "01712-345678", " 01712 345678 ".
 * Checkout (phase 05) and the API reuse this; never compare raw user input with users.phone.
 */
final class PhoneNormalizer
{
    public const PATTERN = '/^01[3-9]\d{8}$/';

    /** Canonical "01XXXXXXXXX", or null when the input is not a valid BD mobile number. */
    public static function normalize(?string $input): ?string
    {
        if ($input === null || trim($input) === '') {
            return null;
        }

        // Only digits and the usual separators are allowed; anything else (letters, Bangla digits) is invalid.
        if (! preg_match('/^[\d\s\-+().]+$/', trim($input))) {
            return null;
        }

        $normalized = validationMobileNumber($input, 'BD');

        if ($normalized === null) {
            return null;
        }

        $normalized = preg_replace('/\D/', '', $normalized);

        return preg_match(self::PATTERN, $normalized) ? $normalized : null;
    }

    public static function isValid(?string $input): bool
    {
        return self::normalize($input) !== null;
    }

    /** "017******78": for places where a number may be shown to someone other than its owner. */
    public static function mask(?string $phone): ?string
    {
        $normalized = self::normalize($phone) ?? $phone;

        if ($normalized === null || strlen($normalized) < 6) {
            return $normalized;
        }

        return substr($normalized, 0, 3).str_repeat('*', strlen($normalized) - 5).substr($normalized, -2);
    }
}
