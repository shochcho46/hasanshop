<?php

namespace Modules\Cart\Tests\Feature;

use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Cart\Contracts\DeliveryQuoter;
use Modules\Cart\Models\Cart;
use Modules\Cart\Models\CartItem;
use Modules\Cart\Services\CartService;
use Modules\Cart\Support\SettingsDeliveryQuoter;
use Modules\Product\Models\Product;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    private CartService $carts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carts = app(CartService::class);
    }

    public function test_resolve_creates_guest_and_user_carts_once(): void
    {
        $guest = $this->carts->resolve(null, null);
        $this->assertTrue($guest->isGuest());
        $this->assertNotNull($guest->expires_at);
        $this->assertTrue($this->carts->resolve(null, $guest->token)->is($guest));

        $this->assertNull($this->carts->resolve(null, null, create: false));

        $user = User::factory()->create();
        $userCart = $this->carts->resolve($user, null);
        $this->assertSame($user->id, $userCart->user_id);
        $this->assertTrue($this->carts->resolve($user, null)->is($userCart));
    }

    public function test_expired_guest_cart_is_not_resolved(): void
    {
        $expired = Cart::factory()->create(['expires_at' => now()->subMinute()]);

        $this->assertNull($this->carts->findGuestCart($expired->token));
    }

    public function test_summary_totals_use_money_and_the_bound_delivery_quoter(): void
    {
        $this->app->instance(DeliveryQuoter::class, new class implements DeliveryQuoter
        {
            public function quote(Money $itemsTotal, ?string $zone = null): Money
            {
                return Money::of('45.50');
            }
        });

        $cart = $this->carts->resolve(null, null);
        $a = Product::factory()->priced('333.33', '199.99')->stock(10)->create();
        $b = Product::factory()->priced('0.10', '0.10')->stock(0, false)->create();
        $this->carts->add($cart, $a->id, 3);
        $this->carts->add($cart, $b->id, 7);

        $summary = $this->carts->summary($cart);

        $this->assertSame('1000.69', $summary->subtotal->toDecimal());       // 999.99 + 0.70
        $this->assertSame('600.67', $summary->itemsTotal->toDecimal());      // 599.97 + 0.70
        $this->assertSame('400.02', $summary->discountTotal->toDecimal());
        $this->assertSame('45.50', $summary->deliveryFee->toDecimal());
        $this->assertSame('646.17', $summary->payable->toDecimal());
        $this->assertSame(10, $summary->count());
        $this->assertSame(40, $summary->lines[0]->discountPercentage);
    }

    public function test_settings_quoter_rules(): void
    {
        $quoter = new SettingsDeliveryQuoter;
        $settings = app(SettingService::class);

        $this->assertSame('0.00', $quoter->quote(Money::zero())->toDecimal());
        $this->assertSame('80.00', $quoter->quote(Money::of('100'))->toDecimal());

        $settings->set('delivery', 'location_based_enabled', true);
        $this->assertSame('130.00', $quoter->quote(Money::of('100'), 'outside_dhaka')->toDecimal());
        $this->assertSame('70.00', $quoter->quote(Money::of('100'), 'inside_dhaka')->toDecimal());
        $this->assertSame('80.00', $quoter->quote(Money::of('100'))->toDecimal());

        $settings->set('delivery', 'free_delivery_threshold', '500.00');
        $this->assertSame('0.00', $quoter->quote(Money::of('500'), 'outside_dhaka')->toDecimal());
        $this->assertSame('130.00', $quoter->quote(Money::of('499.99'), 'outside_dhaka')->toDecimal());
    }

    public function test_merge_skips_unavailable_products_and_caps_at_99(): void
    {
        $user = User::factory()->create();
        $userCart = $this->carts->resolve($user, null);
        $untracked = Product::factory()->stock(0, false)->create();
        $inactive = Product::factory()->create();

        CartItem::factory()->create(['cart_id' => $userCart->id, 'product_id' => $untracked->id, 'quantity' => 60]);
        $guest = $this->carts->resolve(null, null);
        CartItem::factory()->create(['cart_id' => $guest->id, 'product_id' => $untracked->id, 'quantity' => 60]);
        CartItem::factory()->create(['cart_id' => $guest->id, 'product_id' => $inactive->id, 'quantity' => 1]);
        Product::whereKey($inactive->id)->update(['is_active' => false]);

        $merged = $this->carts->mergeGuestIntoUser($guest, $user);

        $this->assertTrue($merged->is($userCart));
        $this->assertSame(99, CartItem::where('cart_id', $userCart->id)->where('product_id', $untracked->id)->value('quantity'));
        $this->assertFalse(CartItem::where('product_id', $inactive->id)->exists());
        $this->assertNull(Cart::find($guest->id));
    }

    public function test_clear_empties_the_cart(): void
    {
        $cart = $this->carts->resolve(null, null);
        $this->carts->add($cart, Product::factory()->create()->id, 2);

        $this->carts->clear($cart);

        $this->assertTrue($this->carts->summary($cart)->isEmpty());
    }

    public function test_prune_command_deletes_only_old_guest_carts(): void
    {
        $old = Cart::factory()->create();
        CartItem::factory()->create(['cart_id' => $old->id]);
        Cart::whereKey($old->id)->update(['updated_at' => now()->subDays(31)]);

        $expired = Cart::factory()->create(['expires_at' => now()->subDay()]);
        $recent = Cart::factory()->create();
        $customer = Cart::factory()->forUser()->create(['expires_at' => null]);
        Cart::whereKey($customer->id)->update(['updated_at' => now()->subDays(400)]);

        $this->artisan('cart:prune')->assertSuccessful();

        $this->assertNull(Cart::find($old->id));
        $this->assertNull(Cart::find($expired->id));
        $this->assertNotNull(Cart::find($recent->id));
        $this->assertNotNull(Cart::find($customer->id));
        $this->assertSame(0, CartItem::where('cart_id', $old->id)->count());
    }
}
