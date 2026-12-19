<?php

namespace Modules\Product\Tests\Unit;

use App\Support\Money;
use Modules\Product\Models\Product;
use Modules\Product\Services\PricingService;
use Tests\TestCase;

class PricingServiceTest extends TestCase
{
    private PricingService $pricing;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pricing = app(PricingService::class);
    }

    private function product(string $regular, string $selling): Product
    {
        return new Product(['regular_price' => $regular, 'selling_price' => $selling]);
    }

    public function test_1000_800_gives_200_and_20_percent(): void
    {
        $p = $this->product('1000.00', '800.00');

        $this->assertInstanceOf(Money::class, $this->pricing->discountAmount($p));
        $this->assertSame('200.00', $this->pricing->discountAmount($p)->toDecimal());
        $this->assertSame(20, $this->pricing->discountPercentage($p));
        $this->assertTrue($this->pricing->hasDiscount($p));
    }

    public function test_equal_prices_have_no_discount(): void
    {
        $p = $this->product('1200.00', '1200.00');

        $this->assertTrue($this->pricing->discountAmount($p)->isZero());
        $this->assertSame(0, $this->pricing->discountPercentage($p));
        $this->assertFalse($this->pricing->hasDiscount($p));
        $this->assertFalse($p->has_discount);
    }

    public function test_1500_1200_gives_20_percent(): void
    {
        $p = $this->product('1500.00', '1200.00');

        $this->assertSame('300.00', $p->discount_amount);
        $this->assertSame(20, $p->discount_percentage);
    }

    public function test_rounding_999_333(): void
    {
        $p = $this->product('999.00', '333.00');

        $this->assertSame('666.00', $this->pricing->discountAmount($p)->toDecimal());
        $this->assertSame(67, $this->pricing->discountPercentage($p)); // 66.67 rounds half-up to 67
    }

    public function test_paisa_amounts_are_exact(): void
    {
        // 0.1 + 0.2 style float traps must not appear.
        $p = $this->product('100.30', '99.99');

        $this->assertSame('0.31', $p->discount_amount);
        $this->assertSame(0, $p->discount_percentage);
    }

    public function test_price_breakdown_returns_decimal_strings(): void
    {
        $this->assertSame([
            'regular' => '1000.00',
            'selling' => '800.00',
            'discount_amount' => '200.00',
            'discount_percentage' => 20,
            'has_discount' => true,
        ], $this->pricing->priceBreakdown($this->product('1000', '800')));
    }

    public function test_selling_above_regular_or_zero_regular_never_yields_negative_discount(): void
    {
        $this->assertSame('0.00', $this->pricing->discountFor('100.00', '150.00')->toDecimal());
        $this->assertSame(0, $this->pricing->percentageFor('0.00', '0.00'));
    }

    public function test_float_input_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->pricing->discountFor(10.5, '5.00');
    }
}
