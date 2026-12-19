<?php

namespace Tests\Feature\I18n;

use Carbon\Carbon;

class LocaleHelpersTest extends I18nTestCase
{
    public function test_bn_digits_only_converts_in_bangla(): void
    {
        app()->setLocale('en');
        $this->assertSame('ORD-202612-00042', bn_digits('ORD-202612-00042'));

        app()->setLocale('bn');
        $this->assertSame('১২৩৪৫৬৭৮৯০', bn_digits('1234567890'));
        $this->assertSame('৪২', bn_digits(42));
        $this->assertSame('', bn_digits(null));
    }

    public function test_money_uses_bangla_digits_in_bangla(): void
    {
        app()->setLocale('en');
        $this->assertSame('৳1,200', money('1200.00'));
        $this->assertSame('৳99.50', money('99.50'));

        app()->setLocale('bn');
        $this->assertSame('৳১,২০০', money('1200.00'));
        $this->assertSame('৳৯৯.৫০', money('99.50'));
    }

    public function test_localized_number(): void
    {
        app()->setLocale('en');
        $this->assertSame('12,345', localized_number(12345));

        app()->setLocale('bn');
        $this->assertSame('১২,৩৪৫', localized_number(12345));
        $this->assertSame('৪.৫', localized_number(4.5, 1));
        $this->assertSame('', localized_number(null));
    }

    public function test_localized_date(): void
    {
        $date = Carbon::create(2026, 12, 19, 15, 30);

        app()->setLocale('en');
        $this->assertSame('19 Dec 2026', localized_date($date));
        $this->assertSame('19 December 2026', localized_date('2026-12-19', 'd F Y'));

        app()->setLocale('bn');
        $this->assertSame('১৯ ডিসেম্বর ২০২৬', localized_date($date));
        $this->assertSame('', localized_date(null));
    }
}
