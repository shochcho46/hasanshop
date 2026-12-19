<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_parses_decimal_strings_and_integers_into_paisa(): void
    {
        $this->assertSame(120000, Money::of('1200')->toPaisa());
        $this->assertSame(120050, Money::of('1200.5')->toPaisa());
        $this->assertSame(120005, Money::of('1200.05')->toPaisa());
        $this->assertSame(-325, Money::of('-3.25')->toPaisa());
        $this->assertSame(50000, Money::of(500)->toPaisa());
        $this->assertSame(0, Money::zero()->toPaisa());
        $this->assertSame(199, Money::ofPaisa(199)->toPaisa());
    }

    public function test_it_rejects_float_input(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::of(12.5);
    }

    public function test_it_rejects_integral_float_input_too(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::of(12.0);
    }

    #[DataProvider('invalidStrings')]
    public function test_it_rejects_malformed_strings(string $value): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::of($value);
    }

    public static function invalidStrings(): array
    {
        return [['abc'], ['1.234'], ['1,200'], [''], ['1e3'], ['.5']];
    }

    public function test_arithmetic_is_exact_and_immutable(): void
    {
        $a = Money::of('0.10');
        $b = Money::of('0.20');

        $sum = $a->add($b);

        $this->assertSame('0.30', $sum->toDecimal());
        $this->assertSame('0.10', $a->toDecimal(), 'original must not change');
        $this->assertSame('1199.99', Money::of('1200')->subtract('0.01')->toDecimal());
        $this->assertSame('3600.00', Money::of('1200')->multiply(3)->toDecimal());
        $this->assertSame('-50.00', Money::of('100')->subtract(Money::of('150'))->toDecimal());
    }

    public function test_percentage_of_rounds_half_up(): void
    {
        // discount 200 of 1200 = 16.67% -> 17
        $this->assertSame(17, Money::of('200')->percentageOf(Money::of('1200')));
        // 1 of 8 = 12.5% -> 13 (half up)
        $this->assertSame(13, Money::of('1')->percentageOf(Money::of('8')));
        // 1 of 9 = 11.11% -> 11
        $this->assertSame(11, Money::of('1')->percentageOf(Money::of('9')));
        $this->assertSame(0, Money::of('10')->percentageOf(Money::zero()));
        $this->assertSame(100, Money::of('50')->percentageOf(Money::of('50')));
    }

    public function test_comparisons(): void
    {
        $this->assertTrue(Money::of('10')->greaterThan('9.99'));
        $this->assertTrue(Money::of('9.99')->lessThan(Money::of('10')));
        $this->assertTrue(Money::of('10.00')->equals('10'));
        $this->assertFalse(Money::of('10.01')->equals('10'));
        $this->assertTrue(Money::zero()->isZero());
        $this->assertTrue(Money::of('-1')->isNegative());
        $this->assertSame('10.00', Money::of('10')->max('5')->toDecimal());
        $this->assertSame('5.00', Money::of('10')->min('5')->toDecimal());
    }

    public function test_formatting(): void
    {
        $this->assertSame('1200.00', Money::of('1200')->toDecimal());
        $this->assertSame('৳1,200', Money::of('1200.00')->format());
        $this->assertSame('৳1,200.50', Money::of('1200.5')->format());
        $this->assertSame('৳0', Money::zero()->format());
        $this->assertSame('-৳1,234,567.89', Money::of('-1234567.89')->format());
        $this->assertSame('"99.90"', json_encode(Money::of('99.9')));
        $this->assertSame('99.90', (string) Money::of('99.9'));
    }

    public function test_from_treats_null_and_empty_as_zero(): void
    {
        $this->assertTrue(Money::from(null)->isZero());
        $this->assertTrue(Money::from('')->isZero());
        $this->assertSame('15.00', Money::from('15')->toDecimal());
    }
}
