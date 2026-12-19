<?php

namespace Modules\Cart\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\Cart\Models\Cart;
use Modules\Cart\Models\CartItem;
use Modules\Cart\Services\CartService;
use Modules\Category\Models\Category;
use Modules\Product\Models\Product;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class CartWebTest extends TestCase
{
    use RefreshDatabase;

    private function product(string $regular = '1000.00', string $selling = '800.00', int $stock = 10, bool $tracked = true): Product
    {
        return Product::factory()->priced($regular, $selling)->stock($stock, $tracked)->create();
    }

    private function guestToken(): ?string
    {
        return session(CartService::SESSION_KEY);
    }

    public function test_guest_adds_a_product_and_gets_the_json_summary(): void
    {
        $product = $this->product('1000.00', '800.00');

        $response = $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 3]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.count', 3)
            ->assertJsonPath('data.count', 3)
            ->assertJsonPath('data.items.0.product.id', $product->id)
            ->assertJsonPath('data.items.0.quantity', 3)
            ->assertJsonPath('data.items.0.unit_regular_price', '1000.00')
            ->assertJsonPath('data.items.0.unit_selling_price', '800.00')
            ->assertJsonPath('data.items.0.unit_discount', '200.00')
            ->assertJsonPath('data.items.0.discount_percentage', 20)
            ->assertJsonPath('data.items.0.line_total', '2400.00')
            ->assertJsonPath('data.subtotal', '3000.00')
            ->assertJsonPath('data.discount_total', '600.00')
            ->assertJsonPath('data.items_total', '2400.00')
            ->assertJsonPath('data.delivery_fee', '80.00')
            ->assertJsonPath('data.payable', '2480.00')
            ->assertJsonPath('data.can_checkout', true);

        $this->assertArrayNotHasKey('cost_price', $response->json('data.items.0.product'));

        $token = $this->guestToken();
        $this->assertNotNull($token);
        $cart = Cart::where('token', $token)->firstOrFail();
        $this->assertNull($cart->user_id);
        $this->assertSame(3, $cart->items()->first()->quantity);

        // Adding again sums into the same line.
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id])->assertOk()->assertJsonPath('data.count', 4);
        $this->assertSame(1, CartItem::count());
        $this->assertSame(1, Cart::count());
    }

    public function test_form_post_redirects_back_and_page_renders(): void
    {
        $product = $this->product('500.00', '500.00');

        $this->from(route('home'))->post(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('home'))
            ->assertSessionHas('message', 'Added to your cart.');

        $this->get(route('shop.cart.index'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('৳1,000')
            ->assertSee('Payable');

        $this->getJson(route('shop.cart.summary'))->assertOk()->assertJsonPath('data.count', 2);
    }

    public function test_empty_cart_reads_do_not_create_a_cart(): void
    {
        $this->get(route('shop.cart.index'))->assertOk()->assertSee('Your cart is empty.');
        $this->getJson(route('shop.cart.summary'))->assertOk()
            ->assertJsonPath('data.count', 0)
            ->assertJsonPath('data.payable', '0.00')
            ->assertJsonPath('data.delivery_fee', '0.00')
            ->assertJsonPath('data.can_checkout', false);

        $this->assertSame(0, Cart::count());
    }

    public function test_update_with_quantity_zero_removes_the_item(): void
    {
        $product = $this->product();
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $item = CartItem::firstOrFail();

        $this->patchJson(route('shop.cart.items.update', $item->id), ['quantity' => 5])
            ->assertOk()->assertJsonPath('data.items.0.quantity', 5);

        $this->patchJson(route('shop.cart.items.update', $item->id), ['quantity' => 0])
            ->assertOk()
            ->assertJsonPath('data.count', 0)
            ->assertJsonPath('data.items', []);

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_delete_removes_the_item(): void
    {
        $product = $this->product();
        $this->post(route('shop.cart.items.store'), ['product_id' => $product->id]);
        $item = CartItem::firstOrFail();

        $this->from(route('shop.cart.index'))->delete(route('shop.cart.items.destroy', $item->id))
            ->assertRedirect(route('shop.cart.index'));

        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }

    public function test_quantity_above_tracked_stock_is_rejected_with_422(): void
    {
        $product = $this->product(stock: 3);

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 4])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('quantity');

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 3])->assertOk();

        // Already 3 in the cart: one more exceeds the stock.
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('quantity');

        $item = CartItem::firstOrFail();
        $this->patchJson(route('shop.cart.items.update', $item->id), ['quantity' => 4])->assertStatus(422);
        $this->assertSame(3, $item->fresh()->quantity);

        // Form submissions get the error back in the session instead.
        $this->from(route('shop.cart.index'))->patch(route('shop.cart.items.update', $item->id), ['quantity' => 9])
            ->assertRedirect(route('shop.cart.index'))
            ->assertSessionHasErrors('quantity');
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = $this->product(stock: 0);

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id])
            ->assertStatus(422)->assertJsonValidationErrors('quantity');
    }

    public function test_untracked_stock_allows_up_to_99_per_line(): void
    {
        $product = $this->product(stock: 0, tracked: false);

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 99])
            ->assertOk()->assertJsonPath('data.items.0.max_qty', 99)->assertJsonPath('data.items.0.availability', 'unlimited');

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('quantity');

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 100])
            ->assertStatus(422)->assertJsonValidationErrors('quantity');
    }

    public function test_stock_drop_after_adding_is_flagged_in_the_summary(): void
    {
        $product = $this->product(stock: 5);
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 4])->assertOk();

        Product::whereKey($product->id)->update(['stock_quantity' => 2]);

        $this->getJson(route('shop.cart.summary'))
            ->assertOk()
            ->assertJsonPath('data.items.0.max_qty', 2)
            ->assertJsonPath('data.items.0.is_purchasable', false)
            ->assertJsonPath('data.can_checkout', false)
            ->assertJsonCount(1, 'data.notices');
    }

    public function test_price_changes_are_reflected_live_and_client_prices_are_ignored(): void
    {
        $product = $this->product('1000.00', '900.00');

        $this->postJson(route('shop.cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => '1.00',
            'selling_price' => '1.00',
            'unit_price' => '1.00',
        ])->assertOk()->assertJsonPath('data.items_total', '1800.00');

        Product::whereKey($product->id)->update(['regular_price' => '1200.00', 'selling_price' => '750.50']);

        $this->getJson(route('shop.cart.summary'))
            ->assertOk()
            ->assertJsonPath('data.items.0.unit_regular_price', '1200.00')
            ->assertJsonPath('data.items.0.unit_selling_price', '750.50')
            ->assertJsonPath('data.items.0.unit_discount', '449.50')
            ->assertJsonPath('data.subtotal', '2400.00')
            ->assertJsonPath('data.discount_total', '899.00')
            ->assertJsonPath('data.items_total', '1501.00')
            ->assertJsonPath('data.payable', '1581.00');

        $this->assertFalse(Schema::hasColumn('cart_items', 'price'));
    }

    public function test_inactive_product_is_removed_from_the_summary_with_a_notice(): void
    {
        $keep = $this->product('100.00', '100.00');
        $gone = $this->product('200.00', '200.00');

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $keep->id])->assertOk();
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $gone->id])->assertOk();

        Product::whereKey($gone->id)->update(['is_active' => false]);

        $this->getJson(route('shop.cart.summary'))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.product.id', $keep->id)
            ->assertJsonPath('data.items_total', '100.00')
            ->assertJsonPath('data.notices.0', "\"{$gone->name}\" is no longer available and was removed from your cart.");

        $this->assertDatabaseMissing('cart_items', ['product_id' => $gone->id]);
    }

    public function test_deleted_product_and_inactive_category_are_dropped(): void
    {
        $deleted = $this->product();
        $hiddenCategory = $this->product();

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $deleted->id])->assertOk();
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $hiddenCategory->id])->assertOk();

        $deleted->delete();
        Category::whereKey($hiddenCategory->category_id)->update(['is_active' => false]);

        $this->getJson(route('shop.cart.summary'))
            ->assertOk()
            ->assertJsonPath('data.items', [])
            ->assertJsonCount(2, 'data.notices');
    }

    public function test_unavailable_products_cannot_be_added(): void
    {
        $inactive = Product::factory()->inactive()->create();
        $inactiveCategory = Product::factory()->for(Category::factory()->inactive())->create();

        foreach ([$inactive->id, $inactiveCategory->id, 999999] as $id) {
            $this->postJson(route('shop.cart.items.store'), ['product_id' => $id])
                ->assertStatus(422)->assertJsonValidationErrors('product_id');
        }

        $this->postJson(route('shop.cart.items.store'), ['product_id' => 'abc', 'quantity' => 0])
            ->assertStatus(422)->assertJsonValidationErrors(['product_id', 'quantity']);
    }

    public function test_an_item_from_another_cart_returns_404(): void
    {
        $product = $this->product();
        $otherItem = CartItem::factory()->create(['product_id' => $product->id, 'quantity' => 1]);

        // Without any cart.
        $this->patchJson(route('shop.cart.items.update', $otherItem->id), ['quantity' => 2])->assertNotFound();

        // With a cart of our own.
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id])->assertOk();

        $this->patchJson(route('shop.cart.items.update', $otherItem->id), ['quantity' => 2])
            ->assertNotFound()->assertJsonPath('success', false);
        $this->deleteJson(route('shop.cart.items.destroy', $otherItem->id))->assertNotFound();

        $this->assertSame(1, $otherItem->fresh()->quantity);
    }

    public function test_login_merges_the_guest_cart_into_the_user_cart(): void
    {
        $user = User::factory()->create(['phone' => '01712345678', 'password' => 'secret123']);
        $shared = $this->product(stock: 5);
        $guestOnly = $this->product(stock: 10);
        $userOnly = $this->product(stock: 10);

        // Existing persistent cart: 3 × shared, 1 × userOnly.
        $userCart = Cart::factory()->forUser($user)->create(['expires_at' => null]);
        CartItem::factory()->create(['cart_id' => $userCart->id, 'product_id' => $shared->id, 'quantity' => 3]);
        CartItem::factory()->create(['cart_id' => $userCart->id, 'product_id' => $userOnly->id, 'quantity' => 1]);

        // Guest session cart: 4 × shared, 2 × guestOnly.
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $shared->id, 'quantity' => 4])->assertOk();
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $guestOnly->id, 'quantity' => 2])->assertOk();
        $guestToken = $this->guestToken();

        $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'secret123'])->assertRedirect();
        $this->assertAuthenticatedAs($user, 'web');

        $this->assertNull(session(CartService::SESSION_KEY));
        $this->assertDatabaseMissing('carts', ['token' => $guestToken]);
        $this->assertSame(1, Cart::count());

        $quantities = CartItem::where('cart_id', $userCart->id)->pluck('quantity', 'product_id')->all();
        ksort($quantities);
        $expected = [$shared->id => 5, $userOnly->id => 1, $guestOnly->id => 2]; // shared: 3 + 4 capped at stock 5
        ksort($expected);
        $this->assertSame($expected, $quantities);

        $this->getJson(route('shop.cart.summary'))->assertOk()->assertJsonPath('data.count', 8);
    }

    public function test_login_adopts_the_guest_cart_when_the_user_has_none(): void
    {
        $user = User::factory()->create(['phone' => '01712345678', 'password' => 'secret123']);
        $product = $this->product();

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();
        $token = $this->guestToken();

        $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'secret123'])->assertRedirect();

        $this->assertDatabaseHas('carts', ['token' => $token, 'user_id' => $user->id, 'expires_at' => null]);
        $this->getJson(route('shop.cart.summary'))->assertOk()->assertJsonPath('data.count', 2);
    }

    public function test_logged_in_customer_has_a_persistent_cart(): void
    {
        $user = User::factory()->create();
        $product = $this->product();

        $this->actingAs($user, 'web')->postJson(route('shop.cart.items.store'), ['product_id' => $product->id])->assertOk();

        $cart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertNull($cart->expires_at);
        $this->assertNull(session(CartService::SESSION_KEY));

        // A fresh session for the same customer sees the same cart.
        $this->flushSession();
        $this->actingAs($user, 'web')->getJson(route('shop.cart.summary'))->assertJsonPath('data.count', 1);
    }

    public function test_delivery_fee_comes_from_settings_and_respects_the_free_threshold(): void
    {
        $settings = app(SettingService::class);
        $settings->set('delivery', 'default_fee', '60.00');
        $product = $this->product('500.00', '500.00');

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id])
            ->assertJsonPath('data.delivery_fee', '60.00')
            ->assertJsonPath('data.payable', '560.00');

        $settings->set('delivery', 'free_delivery_threshold', '1000.00');

        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id])
            ->assertJsonPath('data.items_total', '1000.00')
            ->assertJsonPath('data.delivery_fee', '0.00')
            ->assertJsonPath('data.payable', '1000.00');
    }

    public function test_cart_routes_are_throttled_at_60_per_minute(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson(route('shop.cart.summary'))->assertOk();
        }

        $this->getJson(route('shop.cart.summary'))->assertStatus(429);
    }
}
