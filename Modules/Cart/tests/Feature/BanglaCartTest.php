<?php

namespace Modules\Cart\Tests\Feature;

use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: the cart page, cart JSON messages and cart validation messages in Bangla. */
class BanglaCartTest extends I18nTestCase
{
    use OrderTestHelpers;

    public function test_cart_page_in_bangla(): void
    {
        $product = $this->product('1000.00', '800.00', 10);
        $product->update(['name' => 'Desk Lamp', 'name_bn' => 'টেবিল ল্যাম্প']);

        $this->withSession(['locale' => 'bn']);
        $this->addToSessionCart($product, 2);

        $this->get(route('shop.cart.index'))
            ->assertOk()
            ->assertSee('আপনার কার্ট')
            ->assertSee('২ টি পণ্য')
            ->assertSee('টেবিল ল্যাম্প')
            ->assertSee('৳১,৬০০')
            ->assertSee('মোট পরিশোধযোগ্য')
            ->assertSee('আরও কেনাকাটা করুন')
            ->assertSee('value="2"', false) // the quantity input keeps English digits
            ->assertDontSee('Your cart')
            ->assertDontSee('Continue shopping')
            ->assertDontSee('৳1,600');
    }

    public function test_empty_cart_in_bangla(): void
    {
        $this->get(route('shop.cart.index', ['lang' => 'bn']))
            ->assertOk()
            ->assertSee('আপনার কার্ট খালি।')
            ->assertDontSee('Your cart is empty.');
    }

    public function test_cart_json_and_validation_messages_in_bangla(): void
    {
        $product = $this->product('500.00', '500.00', 3);

        $this->withSession(['locale' => 'bn'])
            ->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertOk()
            ->assertJsonPath('message', 'কার্টে যোগ হয়েছে।');

        $this->withSession(['locale' => 'bn'])
            ->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 5])
            ->assertUnprocessable()
            ->assertJsonPath('errors.quantity.0', fn (string $message) => str_contains($message, 'মাত্র ৩ টি আছে')
                && str_contains($message, 'আপনার কার্টে ইতিমধ্যে ১ টি আছে')
                && ! str_contains($message, 'available'));
    }
}
