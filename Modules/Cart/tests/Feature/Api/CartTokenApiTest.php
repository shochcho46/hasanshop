<?php

namespace Modules\Cart\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Cart\Models\Cart;
use Modules\Product\Models\Product;
use Tests\TestCase;

/** The X-Cart-Token flow of REST API v1 (docs/api/v1.md §5). */
class CartTokenApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_token_is_always_in_the_response(): void
    {
        $this->getJson('/api/v1/cart')
            ->assertOk()
            ->assertJsonPath('data.cart_token', null)
            ->assertJsonPath('data.count', 0)
            ->assertHeaderMissing('X-Cart-Token');

        $product = Product::factory()->priced('500.00', '450.00')->stock(5)->create();
        $response = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->assertOk();

        $this->assertSame(40, strlen($response->json('data.cart_token')));
        $this->assertSame($response->json('data.cart_token'), $response->json('data.token'));
        $response->assertHeader('X-Cart-Token', $response->json('data.cart_token'));
        $this->assertStringNotContainsString('cost_price', $response->getContent());
    }

    public function test_a_refused_first_add_leaves_no_empty_cart_behind(): void
    {
        $inactive = Product::factory()->inactive()->create();

        $this->postJson('/api/v1/cart', ['product_id' => $inactive->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('product_id');
        $this->postJson('/api/v1/cart', ['product_id' => 999999])->assertUnprocessable();

        $this->assertSame(0, Cart::count());

        // A refused add on an existing cart keeps that cart and its lines.
        $product = Product::factory()->stock(2)->create();
        $token = $this->postJson('/api/v1/cart', ['product_id' => $product->id])->json('data.cart_token');
        $this->withHeader('X-Cart-Token', $token)->postJson('/api/v1/cart', ['product_id' => $product->id, 'quantity' => 5])
            ->assertUnprocessable();

        $this->assertSame(1, Cart::count());
        $this->withHeader('X-Cart-Token', $token)->getJson('/api/v1/cart')->assertJsonPath('data.count', 1);
    }
}
