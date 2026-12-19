<?php

namespace Modules\Order\Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Modules\Category\Models\Category;
use Modules\Order\Models\Order;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Product\Models\Product;
use Tests\TestCase;

/**
 * SPEC P18 #1, 2, 3, 13, 20 over the REST API: home -> products -> cart -> checkout -> track.
 */
class GuestApiFlowTest extends TestCase
{
    use OrderTestHelpers;
    use RefreshDatabase;

    private function checkoutBody(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Rahim Uddin',
            'phone' => '+880 1712-345678',
            'address' => 'House 1, Road 2, Dhanmondi',
            'payment_method' => 'cod',
            'note' => 'Call before delivery',
        ];
    }

    public function test_guest_can_browse_add_to_cart_check_out_and_track(): void
    {
        $category = Category::factory()->create(['name' => 'Bags']);
        $product = Product::factory()->priced('1000.00', '800.00', '500.00')->stock(10)->featured()->create(['category_id' => $category->id]);

        // Home
        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data' => ['hero' => ['title', 'subtitle', 'image'], 'announcement_text', 'categories', 'featured', 'latest', 'best_sellers', 'discounted']])
            ->assertJsonPath('data.featured.0.id', $product->id);

        // Products
        $this->getJson('/api/v1/products?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.regular_price', '1000.00')
            ->assertJsonPath('data.0.selling_price', '800.00')
            ->assertJsonPath('data.0.discount_percentage', 20)
            ->assertJsonPath('meta.pagination.per_page', 10)
            ->assertJsonPath('meta.pagination.total', 1);

        // Add to cart (no token yet) -> cart_token comes back
        $add = $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $cartToken = $add->json('data.cart_token');
        $this->assertNotEmpty($cartToken);
        $add->assertHeader('X-Cart-Token', $cartToken);

        // View the cart
        $this->withHeader('X-Cart-Token', $cartToken)->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.cart_token', $cartToken)
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.items_total', '1600.00')
            ->assertJsonPath('data.items.0.product.id', $product->id);

        // Checkout with an Idempotency-Key header
        $key = (string) Str::uuid();
        $checkout = $this->withHeaders(['X-Cart-Token' => $cartToken, 'Idempotency-Key' => $key])
            ->postJson('/api/v1/checkout', $this->checkoutBody());

        $checkout->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.subtotal', '2000.00')
            ->assertJsonPath('data.discount', '400.00')
            ->assertJsonPath('data.delivery_fee', '80.00')
            ->assertJsonPath('data.total', '1680.00')
            ->assertJsonPath('data.payment_method', 'cod')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment.redirect_url', null)
            ->assertJsonPath('data.delivery.phone', '01712345678')
            ->assertJsonStructure(['data' => ['order_number', 'tracking_token', 'tracking_url', 'items' => [['product_name', 'quantity', 'unit_price', 'line_total']]]]);

        $this->assertArrayNotHasKey('unit_cost', $checkout->json('data.items.0'));
        $this->assertArrayNotHasKey('line_cost', $checkout->json('data.items.0'));

        $order = Order::firstOrFail();
        $this->assertSame($order->order_number, $checkout->json('data.order_number'));
        $this->assertNull($order->customer_id);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        // The cart is empty afterwards
        $this->withHeader('X-Cart-Token', $cartToken)->getJson('/api/v1/cart')->assertJsonPath('data.count', 0);

        // Track by token
        $track = $this->getJson('/api/v1/orders/track/'.$checkout->json('data.tracking_token'));
        $track->assertOk()
            ->assertJsonPath('data.order_number', $order->order_number)
            ->assertJsonPath('data.status.value', 'pending')
            ->assertJsonPath('data.customer.phone_masked', '017******78')
            ->assertJsonPath('data.totals.grand_total', '1680.00')
            ->assertJsonPath('data.timeline.0.status', 'pending')
            ->assertJsonStructure(['data' => ['items' => [['product_name', 'quantity', 'unit_price', 'line_total']], 'shipment']]);

        // The tracking resource never carries the full phone, the address, the name or costs.
        $json = $track->getContent();
        $this->assertStringNotContainsString('01712345678', $json);
        $this->assertStringNotContainsString('Dhanmondi', $json);
        $this->assertStringNotContainsString('Rahim', $json);
        $this->assertStringNotContainsString('cost', $json);
        $this->assertStringNotContainsString('Call before delivery', $json);
    }

    public function test_idempotency_key_in_the_body_works_and_a_duplicate_returns_the_same_order(): void
    {
        $product = $this->product(stock: 5);
        $cartToken = $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 1])->json('data.cart_token');
        $key = (string) Str::uuid();

        $first = $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout', $this->checkoutBody(['idempotency_key' => $key]))
            ->assertCreated();

        // Same key again (cart now empty): 200 with the same order, nothing new written.
        $second = $this->withHeader('X-Cart-Token', $cartToken)
            ->postJson('/api/v1/checkout', $this->checkoutBody(['idempotency_key' => $key]))
            ->assertOk()
            ->assertJsonPath('message', 'Order already placed.');

        // And through the header, without any cart token at all.
        $this->flushHeaders();
        $third = $this->withHeader('Idempotency-Key', $key)
            ->postJson('/api/v1/checkout', $this->checkoutBody())
            ->assertOk();

        $this->assertSame($first->json('data.order_number'), $second->json('data.order_number'));
        $this->assertSame($first->json('data.order_number'), $third->json('data.order_number'));
        $this->assertSame(1, Order::count());
        $this->assertSame(4, $product->fresh()->stock_quantity);
    }

    public function test_checkout_requires_an_idempotency_key_and_a_non_empty_cart(): void
    {
        $product = $this->product();
        $cartToken = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.cart_token');

        $this->withHeader('X-Cart-Token', $cartToken)->postJson('/api/v1/checkout', $this->checkoutBody())
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonValidationErrors('idempotency_key');

        $this->flushHeaders();
        $this->withHeader('Idempotency-Key', (string) Str::uuid())->postJson('/api/v1/checkout', $this->checkoutBody())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->withHeaders(['X-Cart-Token' => $cartToken, 'Idempotency-Key' => (string) Str::uuid()])
            ->postJson('/api/v1/checkout', ['payment_method' => 'cod'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'address']);

        $this->assertSame(0, Order::count());
    }

    public function test_client_prices_are_ignored(): void
    {
        $product = $this->product('1000.00', '800.00');
        $cartToken = $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'price' => '1.00', 'selling_price' => '1.00'])->json('data.cart_token');

        $this->withHeaders(['X-Cart-Token' => $cartToken, 'Idempotency-Key' => (string) Str::uuid()])
            ->postJson('/api/v1/checkout', $this->checkoutBody(['total' => '1.00', 'unit_price' => '1.00', 'delivery_fee' => '0.00']))
            ->assertCreated()
            ->assertJsonPath('data.total', '880.00');
    }

    public function test_disabled_cod_and_guest_checkout_are_rejected(): void
    {
        $product = $this->product();
        $cartToken = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.cart_token');

        $this->setting('checkout', 'cod_enabled', false);
        $this->withHeaders(['X-Cart-Token' => $cartToken, 'Idempotency-Key' => (string) Str::uuid()])
            ->postJson('/api/v1/checkout', $this->checkoutBody())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('payment_method');

        $this->setting('checkout', 'cod_enabled', true);
        $this->setting('checkout', 'guest_checkout_enabled', false);
        $this->withHeaders(['X-Cart-Token' => $cartToken, 'Idempotency-Key' => (string) Str::uuid()])
            ->postJson('/api/v1/checkout', $this->checkoutBody())
            ->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->assertSame(0, Order::count());
    }

    public function test_a_logged_in_customer_checks_out_with_the_bearer_cart_and_owns_the_order(): void
    {
        $user = User::factory()->create();
        $product = $this->product();
        $guestToken = $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 2])->json('data.cart_token');

        Passport::actingAs($user, [], 'api');

        // The guest cart named by X-Cart-Token is merged into the customer's cart.
        $this->withHeaders(['X-Cart-Token' => $guestToken, 'Idempotency-Key' => (string) Str::uuid()])
            ->postJson('/api/v1/checkout', $this->checkoutBody())
            ->assertCreated()
            ->assertJsonPath('data.items.0.quantity', 2);

        $this->assertSame($user->id, Order::firstOrFail()->customer_id);
    }

    public function test_online_payment_returns_a_redirect_url(): void
    {
        Http::preventStrayRequests();
        $this->setting('checkout', 'online_payment_enabled', true);
        $this->setting('payment', 'gateway', 'sslcommerz');
        $this->setting('payment', 'sslcommerz_store_id', 'teststore');
        $this->setting('payment', 'sslcommerz_store_password', 'teststore@ssl');
        $this->setting('payment', 'sandbox', true);

        $product = $this->product();
        $cartToken = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.cart_token');

        $response = $this->withHeaders(['X-Cart-Token' => $cartToken, 'Idempotency-Key' => (string) Str::uuid()])
            ->postJson('/api/v1/checkout', $this->checkoutBody(['payment_method' => 'online']))
            ->assertCreated()
            ->assertJsonPath('data.payment_status', 'pending');

        $order = Order::firstOrFail();
        $this->assertSame(route('shop.payment.start', $order->tracking_token), $response->json('data.payment.redirect_url'));
    }

    public function test_checkout_is_rate_limited_at_ten_per_minute(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/checkout', [])->assertUnprocessable();
        }

        $this->postJson('/api/v1/checkout', [])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    public function test_unknown_tracking_token_is_a_generic_404(): void
    {
        $this->getJson('/api/v1/orders/track/'.Str::random(40))
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Resource not found.']);

        $this->getJson('/api/v1/orders/track/not-a-token')->assertNotFound();
    }

    public function test_delivery_quote_follows_the_settings_rules(): void
    {
        $this->getJson('/api/v1/delivery/quote?items_total=500')
            ->assertOk()
            ->assertJsonPath('data.delivery_fee', '80.00')
            ->assertJsonPath('data.payable', '580.00');

        $this->setting('delivery', 'location_based_enabled', true);
        $this->setting('delivery', 'free_delivery_threshold', '2000.00');

        $this->getJson('/api/v1/delivery/quote?items_total=500&zone=outside_dhaka')
            ->assertOk()
            ->assertJsonPath('data.delivery_fee', '130.00')
            ->assertJsonPath('data.free_delivery_remaining', '1500.00');

        $this->getJson('/api/v1/delivery/quote?items_total=2000.00&zone=outside_dhaka')
            ->assertJsonPath('data.delivery_fee', '0.00');

        $this->getJson('/api/v1/delivery/quote?zone=mars')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items_total', 'zone']);
    }
}
