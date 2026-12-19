<?php

namespace Modules\Order\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Modules\Cart\Models\CartItem;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Exceptions\OrderStockException;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderItem;
use Modules\Order\Models\OrderStatusHistory;
use Modules\Order\Services\CheckoutService;
use Modules\Order\Services\OrderNumberGenerator;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Product\Models\InventoryMovement;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_guest_checks_out_with_name_phone_and_address_only(): void
    {
        Event::fake([OrderPlaced::class]);
        $a = $this->product('1000.00', '800.00', 10, '500.00');
        $b = $this->product('300.00', '300.00', 5, '120.50');

        $this->addToSessionCart($a, 2);
        $this->addToSessionCart($b, 1);

        $response = $this->post(route('shop.checkout.store'), $this->checkoutPayload());

        $order = Order::with('items')->sole();
        $response->assertRedirect(route('shop.order.success', $order->tracking_token));

        // Customer snapshot (phone normalised), totals computed with Money.
        $this->assertNull($order->customer_id);
        $this->assertSame('Rahim Uddin', $order->customer_name);
        $this->assertSame('01712345678', $order->customer_phone);
        $this->assertSame('House 1, Road 2, Dhanmondi', $order->customer_address);
        $this->assertSame('2300.00', $order->subtotal);
        $this->assertSame('400.00', $order->discount_total);
        $this->assertSame('1900.00', $order->items_total);
        $this->assertSame('80.00', $order->delivery_fee);
        $this->assertSame('1980.00', $order->grand_total);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertMatchesRegularExpression(OrderNumberGenerator::pattern(), $order->order_number);
        $this->assertSame(40, strlen($order->tracking_token));

        // Item snapshots.
        $line = $order->items->firstWhere('product_id', $a->id);
        $this->assertSame($a->name, $line->product_name);
        $this->assertSame($a->sku, $line->sku);
        $this->assertSame('1000.00', $line->unit_regular_price);
        $this->assertSame('800.00', $line->unit_price);
        $this->assertSame('200.00', $line->unit_discount);
        $this->assertSame('500.00', $line->unit_cost);
        $this->assertSame(2, $line->quantity);
        $this->assertSame('2000.00', $line->line_subtotal);
        $this->assertSame('400.00', $line->line_discount);
        $this->assertSame('1600.00', $line->line_total);
        $this->assertSame('1000.00', $line->line_cost);
        $this->assertSame('120.50', $order->items->firstWhere('product_id', $b->id)->line_cost);

        // Stock deducted through InventoryService (sale movements), sold_count incremented.
        $this->assertSame(8, $a->fresh()->stock_quantity);
        $this->assertSame(4, $b->fresh()->stock_quantity);
        $this->assertSame(2, (int) $a->fresh()->sold_count);
        $this->assertSame(2, InventoryMovement::where('type', 'sale')->where('reference_id', $order->id)->count());

        // First history row null → pending; cart emptied; event dispatched.
        $history = OrderStatusHistory::where('order_id', $order->id)->sole();
        $this->assertNull($history->from_status);
        $this->assertSame(OrderStatus::Pending, $history->to_status);
        $this->assertSame('guest', $history->changed_by_type);
        $this->assertSame(0, CartItem::count());
        Event::assertDispatched(OrderPlaced::class, fn (OrderPlaced $e) => $e->order->is($order));

        // Success page.
        $this->get(route('shop.order.success', $order->tracking_token))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($a->name)
            ->assertSee('৳2,300')
            ->assertSee('-৳400')
            ->assertSee('৳80')
            ->assertSee('৳1,980')
            ->assertSee('Cash on delivery')
            ->assertSee(route('shop.track', $order->tracking_token));
    }

    public function test_checkout_page_renders_with_a_fresh_idempotency_key(): void
    {
        $this->get(route('shop.checkout'))->assertRedirect(route('shop.cart.index'));

        $this->addToSessionCart($this->product(), 1);

        $first = $this->get(route('shop.checkout'))->assertOk()->assertSee('Place order')->assertSee('name="idempotency_key"', false);
        $second = $this->get(route('shop.checkout'))->assertOk();

        preg_match('/name="idempotency_key" value="([^"]+)"/', $first->getContent(), $a);
        preg_match('/name="idempotency_key" value="([^"]+)"/', $second->getContent(), $b);
        $this->assertNotEmpty($a[1]);
        $this->assertNotSame($a[1], $b[1]);
    }

    public function test_disabled_cod_returns_422(): void
    {
        $this->setting('checkout', 'cod_enabled', false);
        $this->addToSessionCart($this->product(), 1);

        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_disabled_or_unconfigured_online_payment_returns_422(): void
    {
        $this->addToSessionCart($this->product(), 1);

        // Disabled (default).
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['payment_method' => 'online']))
            ->assertStatus(422)->assertJsonValidationErrors('payment_method');

        // Enabled but no gateway credentials: still not available.
        $this->setting('checkout', 'online_payment_enabled', true);
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['payment_method' => 'online']))
            ->assertStatus(422)->assertJsonValidationErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_online_order_starts_with_payment_pending_when_a_gateway_is_configured(): void
    {
        $this->setting('checkout', 'online_payment_enabled', true);
        $this->setting('payment', 'gateway', 'sslcommerz');
        $this->setting('payment', 'sslcommerz_store_id', 'store');
        $this->setting('payment', 'sslcommerz_store_password', 'secret');
        $this->addToSessionCart($this->product(), 1);

        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['payment_method' => 'online']))
            ->assertCreated()
            ->assertJsonPath('data.payment.status', 'pending');

        $this->assertSame(PaymentStatus::Pending, Order::sole()->payment_status);
    }

    public function test_service_rejects_an_unavailable_payment_method_even_without_the_form_request(): void
    {
        $this->setting('checkout', 'cod_enabled', false);
        $product = $this->product();

        $this->expectException(ValidationException::class);

        try {
            $this->placeOrder([[$product, 1]]);
        } finally {
            $this->assertSame(10, $product->fresh()->stock_quantity);
        }
    }

    public function test_validation_requires_bd_mobile_name_address_and_zone_when_location_based(): void
    {
        $this->addToSessionCart($this->product(), 1);

        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload([
            'name' => str_repeat('a', 101),
            'phone' => '12345',
            'address' => '',
        ]))->assertStatus(422)->assertJsonValidationErrors(['name', 'phone', 'address']);

        $this->setting('delivery', 'location_based_enabled', true);
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload())
            ->assertStatus(422)->assertJsonValidationErrors('zone');

        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['zone' => 'mars']))
            ->assertStatus(422)->assertJsonValidationErrors('zone');

        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['zone' => 'outside_dhaka']))
            ->assertCreated()
            ->assertJsonPath('data.totals.delivery_fee', setting('delivery.outside_dhaka_fee'));

        $this->assertSame('outside_dhaka', Order::sole()->delivery_zone);
    }

    public function test_client_prices_are_ignored(): void
    {
        $product = $this->product('1000.00', '900.00');
        $this->addToSessionCart($product, 1);

        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload([
            'unit_price' => '1.00', 'grand_total' => '1.00', 'delivery_fee' => '0.00',
        ]))->assertCreated();

        $order = Order::sole();
        $this->assertSame('900.00', $order->items_total);
        $this->assertSame('980.00', $order->grand_total);
    }

    public function test_product_price_edit_after_the_order_leaves_order_items_unchanged(): void
    {
        $product = $this->product('1000.00', '800.00', 10, '500.00');
        $order = $this->placeOrder([[$product, 2]]);

        $product->update(['regular_price' => '2000.00', 'selling_price' => '1500.00', 'cost_price' => '900.00', 'name' => 'Renamed']);

        $item = OrderItem::where('order_id', $order->id)->sole();
        $this->assertSame('1000.00', $item->unit_regular_price);
        $this->assertSame('800.00', $item->unit_price);
        $this->assertSame('500.00', $item->unit_cost);
        $this->assertSame('1600.00', $item->line_total);
        $this->assertNotSame('Renamed', $item->product_name);
        $this->assertSame('1680.00', $order->fresh()->grand_total);
    }

    public function test_changed_delivery_settings_leave_the_existing_order_fee_unchanged(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);
        $this->assertSame('80.00', $order->delivery_fee);

        $this->setting('delivery', 'default_fee', '150.00');
        $this->setting('delivery', 'free_delivery_threshold', '1.00');

        $fresh = $order->fresh();
        $this->assertSame('80.00', $fresh->delivery_fee);
        $this->assertSame('880.00', $fresh->grand_total);
    }

    public function test_duplicate_idempotency_key_returns_the_same_order_and_deducts_stock_once(): void
    {
        Event::fake([OrderPlaced::class]);
        $product = $this->product(stock: 10);
        $this->addToSessionCart($product, 3);
        $payload = $this->checkoutPayload();

        $first = $this->post(route('shop.checkout.store'), $payload);
        $order = Order::sole();
        $first->assertRedirect(route('shop.order.success', $order->tracking_token));

        // Refill the cart and resubmit the same form: the first order comes back, nothing new happens.
        $this->addToSessionCart($product, 2);
        $this->post(route('shop.checkout.store'), $payload)
            ->assertRedirect(route('shop.order.success', $order->tracking_token));

        $this->assertSame(1, Order::count());
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::where('type', 'sale')->count());
        Event::assertDispatchedTimes(OrderPlaced::class, 1);

        // Service level as well.
        $service = app(CheckoutService::class);
        $data = $this->checkoutData(['idempotency_key' => 'fixed-key-1234567890']);
        $one = $service->place($data, null, $this->cartWith([[$product, 1]]));
        $two = $service->place($data, null, $this->cartWith([[$product, 1]]));
        $this->assertTrue($one->is($two));
        $this->assertSame(6, $product->fresh()->stock_quantity);
    }

    public function test_an_idempotency_key_of_another_customer_is_rejected(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $product = $this->product();
        $data = $this->checkoutData(['idempotency_key' => 'shared-key-1234567890']);

        app(CheckoutService::class)->place($data, $owner, $this->cartWith([[$product, 1]], $owner));

        $this->expectException(ValidationException::class);
        app(CheckoutService::class)->place($data, $other, $this->cartWith([[$product, 1]], $other));
    }

    public function test_two_sequential_checkouts_for_the_last_unit_second_fails_and_stock_never_goes_negative(): void
    {
        $product = $this->product(stock: 1);
        // Both carts were filled while one unit was still available.
        $cartA = $this->cartWith([[$product, 1]]);
        $cartB = $this->cartWith([[$product, 1]]);
        $service = app(CheckoutService::class);

        $service->place($this->checkoutData(), null, $cartA);

        try {
            $service->place($this->checkoutData(['phone' => '01812345678']), null, $cartB);
            $this->fail('The second checkout should have failed.');
        } catch (OrderStockException $e) {
            $this->assertSame($product->id, $e->products[0]['product_id']);
            $this->assertSame(0, $e->products[0]['available']);
            $this->assertStringContainsString($product->name, $e->errors()['items'][0]);
        }

        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, InventoryMovement::where('type', 'sale')->count());
        // The failed cart is kept so the customer can fix it.
        $this->assertSame(1, $cartB->items()->count());
    }

    public function test_insufficient_stock_over_http_is_422_listing_the_products(): void
    {
        $product = $this->product(stock: 2);
        $this->addToSessionCart($product, 2);
        $product->forceFill(['stock_quantity' => 1])->save();

        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('items');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $product->fresh()->stock_quantity);
    }

    public function test_untracked_products_are_not_deducted(): void
    {
        $product = $this->product(stock: 0, tracked: false);
        $order = $this->placeOrder([[$product, 5]]);

        $this->assertSame(5, $order->items->first()->quantity);
        $this->assertSame(0, $product->fresh()->stock_quantity);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_empty_cart_cannot_check_out(): void
    {
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload())
            ->assertStatus(422)->assertJsonValidationErrors('cart');
    }

    public function test_guest_checkout_disabled_requires_login_and_customers_still_check_out(): void
    {
        $this->setting('checkout', 'guest_checkout_enabled', false);
        $product = $this->product();

        $this->get(route('shop.checkout'))->assertRedirect(route('login'));
        $this->addToSessionCart($product, 1);
        $this->post(route('shop.checkout.store'), $this->checkoutPayload())->assertRedirect(route('login'));
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload())->assertStatus(401);
        $this->assertSame(0, Order::count());

        $user = User::factory()->create();
        $this->actingAs($user);
        $this->addToSessionCart($product, 1);
        $this->get(route('shop.checkout'))->assertOk()->assertSee($user->name);

        $this->post(route('shop.checkout.store'), $this->checkoutPayload())->assertRedirect();
        $order = Order::sole();
        $this->assertSame($user->id, $order->customer_id);
        $this->assertSame('customer', $order->histories()->first()->changed_by_type);
    }

    public function test_quote_endpoint_returns_the_live_delivery_fee(): void
    {
        $this->setting('delivery', 'location_based_enabled', true);
        $this->setting('delivery', 'inside_dhaka_fee', '60.00');
        $this->setting('delivery', 'outside_dhaka_fee', '120.00');

        $this->getJson(route('shop.checkout.quote'))->assertOk()->assertJsonPath('data.delivery_fee', '0.00');

        $this->addToSessionCart($this->product('500.00', '500.00'), 1);

        $this->getJson(route('shop.checkout.quote', ['zone' => 'inside_dhaka']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.items_total', '500.00')
            ->assertJsonPath('data.delivery_fee', '60.00')
            ->assertJsonPath('data.payable', '560.00');

        $this->getJson(route('shop.checkout.quote', ['zone' => 'outside_dhaka']))->assertJsonPath('data.delivery_fee', '120.00');
        $this->getJson(route('shop.checkout.quote'))->assertJsonPath('data.delivery_fee', '80.00');
        $this->getJson(route('shop.checkout.quote', ['zone' => 'mars']))->assertStatus(422);
    }

    public function test_checkout_is_throttled_at_ten_per_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson(route('shop.checkout.store'), [])->assertStatus(422);
        }

        $this->postJson(route('shop.checkout.store'), [])->assertStatus(429);
    }
}
