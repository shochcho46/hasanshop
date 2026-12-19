<?php

namespace Modules\Order\Tests\Support;

use App\Models\User;
use Illuminate\Support\Str;
use Modules\Cart\Models\Cart;
use Modules\Cart\Services\CartService;
use Modules\Order\DataTransferObjects\CheckoutData;
use Modules\Order\Models\Order;
use Modules\Order\Services\CheckoutService;
use Modules\Product\Models\Product;
use Modules\Setting\Services\SettingService;

trait OrderTestHelpers
{
    protected function product(string $regular = '1000.00', string $selling = '800.00', int $stock = 10, string $cost = '500.00', bool $tracked = true): Product
    {
        return Product::factory()->priced($regular, $selling, $cost)->stock($stock, $tracked)->create();
    }

    protected function setting(string $group, string $key, mixed $value): void
    {
        app(SettingService::class)->set($group, $key, $value);
    }

    /** A guest (or customer) cart holding the given [product, qty] pairs. */
    protected function cartWith(array $lines, ?User $user = null): Cart
    {
        $carts = app(CartService::class);
        $cart = $carts->resolve($user, null, true);

        foreach ($lines as [$product, $qty]) {
            $carts->add($cart, $product->id, $qty);
        }

        return $cart;
    }

    protected function checkoutData(array $overrides = []): CheckoutData
    {
        return CheckoutData::fromArray($overrides + [
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'address' => 'House 1, Road 2, Dhanmondi',
            'zone' => null,
            'payment_method' => 'cod',
            'note' => null,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }

    protected function placeOrder(array $lines, array $overrides = [], ?User $user = null): Order
    {
        return app(CheckoutService::class)->place($this->checkoutData($overrides), $user, $this->cartWith($lines, $user));
    }

    /** Valid form payload for POST /checkout. */
    protected function checkoutPayload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Rahim Uddin',
            'phone' => '+880 1712-345678',
            'address' => 'House 1, Road 2, Dhanmondi',
            'payment_method' => 'cod',
            'idempotency_key' => (string) Str::uuid(),
        ];
    }

    /** Put a product in the current test session's guest cart through the real endpoint. */
    protected function addToSessionCart(Product $product, int $qty = 1): void
    {
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => $qty])->assertOk();
    }
}
