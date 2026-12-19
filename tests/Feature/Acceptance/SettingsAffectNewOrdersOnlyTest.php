<?php

namespace Tests\Feature\Acceptance;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

/**
 * Phase 13, SPEC P18 #22 (and #10): settings and product changes affect new orders only.
 * The existing order keeps its fee, prices and cost snapshots; the next order uses the new values.
 */
class SettingsAffectNewOrdersOnlyTest extends TestCase
{
    use RefreshDatabase;

    private function checkout(Product $product, int $qty, array $overrides = []): Order
    {
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => $qty])->assertOk();
        $this->post(route('shop.checkout.store'), $overrides + [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'address' => 'House 1, Road 2, Dhanmondi',
            'payment_method' => 'cod',
            'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }

    public function test_new_settings_and_prices_apply_to_new_orders_and_never_to_existing_ones(): void
    {
        $settings = app(SettingService::class);
        $settings->set('delivery', 'default_fee', '80.00');
        $product = Product::factory()->priced('1000.00', '800.00', '500.00')->stock(20)->create();

        $first = $this->checkout($product, 1);
        $this->assertSame('80.00', (string) $first->delivery_fee);
        $this->assertSame('880.00', (string) $first->grand_total);

        // The owner turns on location-based fees and changes the product's price and cost.
        $settings->set('delivery', 'default_fee', '100.00');
        $settings->set('delivery', 'location_based_enabled', true);
        $settings->set('delivery', 'inside_dhaka_fee', '60.00');
        $settings->set('delivery', 'outside_dhaka_fee', '150.00');
        $product->update(['regular_price' => '1200.00', 'selling_price' => '1100.00', 'cost_price' => '700.00']);

        $second = $this->checkout($product, 1, ['zone' => 'outside_dhaka']);

        // The new order uses the new rules and prices.
        $this->assertSame('150.00', (string) $second->delivery_fee);
        $this->assertSame('outside_dhaka', $second->delivery_zone);
        $this->assertSame('1250.00', (string) $second->grand_total);
        $this->assertSame('700.00', (string) $second->items()->sole()->unit_cost);

        // The old order is untouched: fee, totals and item snapshots.
        $first->refresh();
        $this->assertSame('80.00', (string) $first->delivery_fee);
        $this->assertSame('880.00', (string) $first->grand_total);
        $item = $first->items()->sole();
        $this->assertSame('1000.00', (string) $item->unit_regular_price);
        $this->assertSame('800.00', (string) $item->unit_price);
        $this->assertSame('500.00', (string) $item->unit_cost);

        // A free-delivery threshold added later applies to the next order only.
        $settings->set('delivery', 'free_delivery_threshold', '1000.00');
        $third = $this->checkout($product, 1, ['zone' => 'outside_dhaka']);
        $this->assertSame('0.00', (string) $third->delivery_fee);
        $this->assertSame('150.00', (string) $second->fresh()->delivery_fee);
    }
}
