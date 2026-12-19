<?php

namespace Modules\Order\Tests\Feature;

use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Cart\Contracts\DeliveryQuoter;
use Modules\Order\Services\DeliveryFeeService;
use Modules\Order\Services\OrderNumberGenerator;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\TestCase;

class DeliveryFeeAndNumberingTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private function fees(): DeliveryFeeService
    {
        return app(DeliveryFeeService::class);
    }

    public function test_default_fee(): void
    {
        $this->assertSame('80.00', $this->fees()->quote(Money::of('500.00'), null)->toDecimal());
        $this->setting('delivery', 'default_fee', '65.50');
        $this->assertSame('65.50', $this->fees()->quote(Money::of('500.00'), 'inside_dhaka')->toDecimal(), 'zones are ignored while location-based fees are off');
        $this->assertSame([], $this->fees()->zones());
    }

    public function test_zone_fees_when_location_based(): void
    {
        $this->setting('delivery', 'location_based_enabled', true);
        $this->setting('delivery', 'inside_dhaka_fee', '60.00');
        $this->setting('delivery', 'outside_dhaka_fee', '130.00');

        $this->assertSame('60.00', $this->fees()->quote(Money::of('500.00'), 'inside_dhaka')->toDecimal());
        $this->assertSame('130.00', $this->fees()->quote(Money::of('500.00'), 'outside_dhaka')->toDecimal());
        $this->assertSame('80.00', $this->fees()->quote(Money::of('500.00'), null)->toDecimal(), 'no zone → default');
        $this->assertSame([
            'inside_dhaka' => ['label' => 'Inside Dhaka', 'fee' => '60.00'],
            'outside_dhaka' => ['label' => 'Outside Dhaka', 'fee' => '130.00'],
        ], $this->fees()->zones());
    }

    public function test_free_threshold_wins_over_every_other_rule(): void
    {
        $this->setting('delivery', 'location_based_enabled', true);
        $this->setting('delivery', 'free_delivery_threshold', '2000.00');

        $this->assertSame('0.00', $this->fees()->quote(Money::of('2000.00'), 'outside_dhaka')->toDecimal());
        $this->assertSame('0.00', $this->fees()->quote(Money::of('2500.00'), null)->toDecimal());
        $this->assertFalse($this->fees()->quote(Money::of('1999.99'), 'outside_dhaka')->isZero());
    }

    public function test_cart_quoter_is_bound_to_the_delivery_fee_service(): void
    {
        $this->assertInstanceOf(DeliveryFeeService::class, app(DeliveryQuoter::class));
    }

    public function test_order_number_format_is_sequential_per_month_and_unique(): void
    {
        $numbers = app(OrderNumberGenerator::class);
        $dec = Carbon::create(2026, 12, 5);
        $jan = Carbon::create(2027, 1, 2);

        $this->assertSame('ORD-202612-00001', $numbers->next($dec));
        $this->assertSame('ORD-202612-00002', $numbers->next($dec));
        $this->assertSame('ORD-202701-00001', $numbers->next($jan));
        $this->assertSame('ORD-202612-00003', $numbers->next($dec));
        $this->assertMatchesRegularExpression(OrderNumberGenerator::pattern(), $numbers->next());
    }

    public function test_placed_orders_get_unique_numbers_and_tokens(): void
    {
        $product = $this->product(stock: 50);
        $orders = collect(range(1, 5))->map(fn () => $this->placeOrder([[$product, 1]]));

        $this->assertCount(5, $orders->pluck('order_number')->unique());
        $this->assertCount(5, $orders->pluck('tracking_token')->unique());
        $orders->each(fn ($o) => $this->assertMatchesRegularExpression('/^ORD-\d{6}-\d{5}$/', $o->order_number));
        $this->assertSame('ORD-'.now()->format('Ym').'-00005', $orders->last()->order_number);
    }
}
