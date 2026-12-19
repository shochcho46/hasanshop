<?php

namespace Modules\Order\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private function order(): Order
    {
        $order = $this->placeOrder([[$this->product(), 2]], ['address' => 'Secret Street 42, Gulshan']);
        app(OrderStateMachine::class)->transition($order, OrderStatus::Confirmed, Actor::system(), 'internal staff remark');

        return $order;
    }

    public function test_tracking_by_token_shows_timeline_items_totals_and_masked_phone(): void
    {
        $order = $this->order();

        $this->get(route('shop.track', $order->tracking_token))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Confirmed')
            ->assertSee('Pending')
            ->assertSee($order->items->first()->product_name)
            ->assertSee('৳1,680')
            ->assertSee('017******78')
            ->assertDontSee('01712345678')
            ->assertDontSee('Secret Street')
            ->assertDontSee('internal staff remark');
    }

    public function test_wrong_token_returns_404(): void
    {
        $this->order();

        $this->get(route('shop.track', str_repeat('a', 40)))->assertNotFound();
        $this->get('/track/short')->assertNotFound();
        $this->get(route('shop.order.success', str_repeat('b', 40)))->assertNotFound();
        $this->getJson(route('api.v1.track.show', str_repeat('a', 40)))->assertNotFound()->assertJsonPath('success', false);
    }

    public function test_lookup_redirects_only_when_order_number_and_phone_both_match(): void
    {
        $order = $this->order();
        $other = $this->placeOrder([[$this->product(), 1]], ['phone' => '01898765432']);

        $this->get(route('shop.track.lookup'))->assertOk()->assertSee('Track your order');

        // Mismatched phone (another order's phone) fails without revealing anything.
        $this->get(route('shop.track.lookup', ['order_number' => $order->order_number, 'phone' => '01898765432']))
            ->assertOk()
            ->assertSee('We could not find an order')
            ->assertDontSee($order->tracking_token)
            ->assertDontSee($other->tracking_token);

        $this->get(route('shop.track.lookup', ['order_number' => 'ORD-000000-00000', 'phone' => '01712345678']))
            ->assertOk()->assertSee('We could not find an order');

        $this->get(route('shop.track.lookup', ['order_number' => $order->order_number]))
            ->assertOk()->assertSee('field is required');

        // Any accepted phone format matches the normalised snapshot.
        $this->get(route('shop.track.lookup', ['order_number' => strtolower($order->order_number), 'phone' => '+8801712-345678']))
            ->assertRedirect(route('shop.track', $order->tracking_token));
    }

    public function test_lookup_is_throttled_at_ten_per_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get(route('shop.track.lookup', ['order_number' => 'ORD-X', 'phone' => '01712345678']))->assertOk();
        }

        $this->get(route('shop.track.lookup', ['order_number' => 'ORD-X', 'phone' => '01712345678']))->assertStatus(429);
    }

    public function test_api_tracking_resource_has_no_full_phone_or_address(): void
    {
        $order = $this->order();

        $response = $this->getJson(route('api.v1.track.show', $order->tracking_token))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order_number', $order->order_number)
            ->assertJsonPath('data.status.value', 'confirmed')
            ->assertJsonPath('data.customer.phone_masked', '017******78')
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.totals.grand_total', '1680.00')
            ->assertJsonPath('data.timeline.0.status', 'pending')
            ->assertJsonPath('data.timeline.1.status', 'confirmed')
            ->assertJsonPath('data.shipment', null);

        $json = $response->getContent();
        $this->assertStringNotContainsString('01712345678', $json);
        $this->assertStringNotContainsString('Secret Street', $json);
        $this->assertStringNotContainsString('cost', $json);
        $this->assertStringNotContainsString('internal staff remark', $json);
        $this->assertStringNotContainsString('idempotency', $json);
    }

    public function test_courier_tracking_is_shown_when_a_provider_has_it(): void
    {
        $order = $this->order();
        $this->app->bind(ShipmentTrackingProvider::class, fn () => new class implements ShipmentTrackingProvider
        {
            public function forOrder(Order $order): ?array
            {
                return ['provider' => 'steadfast', 'tracking_code' => 'SF123XYZ', 'status' => 'in_review', 'tracking_url' => 'https://steadfast.com.bd/t/SF123XYZ'];
            }
        });

        $this->get(route('shop.track', $order->tracking_token))
            ->assertOk()
            ->assertSee('SF123XYZ')
            ->assertSee('Track with the courier');
    }
}
