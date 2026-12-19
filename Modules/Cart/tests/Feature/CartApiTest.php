<?php

namespace Modules\Cart\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Modules\Cart\Models\Cart;
use Modules\Cart\Models\CartItem;
use Modules\Product\Models\Product;
use Tests\TestCase;

class CartApiTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $regular = '1000.00', string $selling = '800.00', int $stock = 10): Product
    {
        return Product::factory()->priced($regular, $selling)->stock($stock)->create();
    }

    public function test_guest_adds_to_cart_and_receives_a_token(): void
    {
        $product = $this->product();

        $response = $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 2]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.count', 2)
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('data.items.0.line_total', '1600.00')
            ->assertJsonPath('data.payable', '1680.00');

        $token = $response->json('data.token');
        $this->assertSame(40, strlen($token));
        $response->assertHeader('X-Cart-Token', $token);
        $this->assertDatabaseHas('carts', ['token' => $token, 'user_id' => null]);
    }

    public function test_the_cart_is_identified_by_the_x_cart_token_header(): void
    {
        $a = $this->product();
        $b = $this->product('300.00', '300.00');

        $token = $this->postJson('/api/v1/cart', ['product_id' => $a->id])->json('data.token');

        $this->withHeader('X-Cart-Token', $token)
            ->postJson('/api/v1/cart', ['product_id' => $b->id, 'quantity' => 3])
            ->assertOk()
            ->assertJsonPath('data.token', $token)
            ->assertJsonPath('data.count', 4);

        $this->assertSame(1, Cart::count());

        $this->withHeader('X-Cart-Token', $token)->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.items_total', '1700.00');

        // No header: an empty cart, and nothing is created by a read.
        $this->withHeaders(['X-Cart-Token' => ''])->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.count', 0)->assertJsonPath('data.token', null);
        $this->withHeader('X-Cart-Token', 'not-a-valid-token')->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.count', 0);
        $this->assertSame(1, Cart::count());
    }

    public function test_put_updates_and_quantity_zero_removes(): void
    {
        $product = $this->product();
        $token = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.token');
        $itemId = $this->withHeader('X-Cart-Token', $token)->getJson('/api/v1/cart')->json('data.items.0.item_id');

        $this->withHeader('X-Cart-Token', $token)->putJson("/api/v1/cart/{$itemId}", ['quantity' => 4])
            ->assertOk()->assertJsonPath('data.items.0.quantity', 4);

        $this->withHeader('X-Cart-Token', $token)->putJson("/api/v1/cart/{$itemId}", ['quantity' => 11])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonValidationErrors('quantity');

        $this->withHeader('X-Cart-Token', $token)->putJson("/api/v1/cart/{$itemId}", ['quantity' => 0])
            ->assertOk()->assertJsonPath('data.items', []);

        $this->assertDatabaseMissing('cart_items', ['id' => $itemId]);
    }

    public function test_delete_removes_an_item(): void
    {
        $product = $this->product();
        $token = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.token');
        $itemId = CartItem::firstOrFail()->id;

        $this->withHeader('X-Cart-Token', $token)->deleteJson("/api/v1/cart/{$itemId}")
            ->assertOk()->assertJsonPath('data.count', 0);
    }

    public function test_an_item_from_another_cart_returns_404(): void
    {
        $product = $this->product();
        $mine = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.token');
        $theirs = CartItem::factory()->create(['product_id' => $product->id]);

        $this->withHeader('X-Cart-Token', $mine)->putJson("/api/v1/cart/{$theirs->id}", ['quantity' => 2])
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Resource not found.');
        $this->withHeader('X-Cart-Token', $mine)->deleteJson("/api/v1/cart/{$theirs->id}")->assertNotFound();
        $this->putJson("/api/v1/cart/{$theirs->id}", ['quantity' => 2])->assertNotFound();

        $this->assertDatabaseHas('cart_items', ['id' => $theirs->id, 'quantity' => 1]);
    }

    public function test_quantity_above_stock_is_rejected(): void
    {
        $product = $this->product(stock: 2);

        $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 3])
            ->assertStatus(422)->assertJsonValidationErrors('quantity');
    }

    public function test_authenticated_customer_uses_the_persistent_cart_and_merges_the_guest_token(): void
    {
        $user = User::factory()->create();
        $product = $this->product(stock: 10);
        $guestToken = $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 2])->json('data.token');

        Passport::actingAs($user, [], 'api');

        $response = $this->withHeader('X-Cart-Token', $guestToken)->getJson('/api/v1/cart');
        $response->assertOk()->assertJsonPath('data.count', 2);

        $userCart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertSame($response->json('data.token'), $userCart->token);

        $this->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 1])
            ->assertOk()->assertJsonPath('data.count', 3);
        $this->assertSame(1, Cart::count());
    }

    public function test_a_customer_cart_token_does_not_open_the_cart_for_guests(): void
    {
        $user = User::factory()->create();
        $cart = Cart::factory()->forUser($user)->create(['expires_at' => null]);
        $item = CartItem::factory()->create(['cart_id' => $cart->id, 'product_id' => $this->product()->id]);

        $this->withHeader('X-Cart-Token', $cart->token)->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.count', 0);
        $this->withHeader('X-Cart-Token', $cart->token)->deleteJson("/api/v1/cart/{$item->id}")->assertNotFound();
        $this->assertDatabaseHas('cart_items', ['id' => $item->id]);
    }

    public function test_inactive_product_is_dropped_from_the_api_cart(): void
    {
        $product = $this->product();
        $token = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.token');

        Product::whereKey($product->id)->update(['is_active' => false]);

        $this->withHeader('X-Cart-Token', $token)->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.items', [])
            ->assertJsonCount(1, 'data.notices');
    }
}
