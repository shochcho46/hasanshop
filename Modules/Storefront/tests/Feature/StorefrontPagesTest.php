<?php

namespace Modules\Storefront\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Order\Models\Order;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Product\Models\Product;
use Tests\TestCase;

class StorefrontPagesTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_home_renders_with_no_catalog_data(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Start shopping')
            ->assertSee('id="sf-config"', false)
            // Empty sections are hidden.
            ->assertDontSee('Hot deals')
            ->assertDontSee('Best sellers');
    }

    public function test_home_renders_seeded_sections_and_hero_title_from_settings(): void
    {
        $this->setting('general', 'hero_title', 'Aurora test headline');
        $category = Category::factory()->create(['name' => 'Gadgets Zone']);
        $featured = Product::factory()->featured()->for($category)->create(['name' => 'Featured Lamp']);
        $deal = Product::factory()->priced('1000.00', '800.00')->for($category)->create(['name' => 'Deal Kettle']);
        Product::factory()->for($category)->create(['name' => 'Best Mug', 'sold_count' => 40]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Aurora test headline')
            ->assertSee('Gadgets Zone')
            ->assertSee($featured->name)
            ->assertSee($deal->name)
            ->assertSee('Hot deals')
            ->assertSee('Best Mug')
            ->assertSee(route('shop.product', $featured->slug));
    }

    public function test_home_does_not_load_bootstrap(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('bootstrap', false);
    }

    public function test_shop_category_and_search_listings_render(): void
    {
        $category = Category::factory()->create(['name' => 'Kitchen']);
        $product = Product::factory()->for($category)->create(['name' => 'Copper Pan']);
        Product::factory()->create(['name' => 'Garden Hose']);

        $this->get(route('shop.index'))->assertOk()->assertSee('Copper Pan')->assertSee('Garden Hose');

        $this->get(route('shop.category', $category->slug))
            ->assertOk()
            ->assertSee('Copper Pan')
            ->assertDontSee('Garden Hose');

        $this->get(route('shop.search', ['q' => 'Copper']))
            ->assertOk()
            ->assertSee('Copper Pan')
            ->assertDontSee('Garden Hose');

        $this->get(route('shop.search'))->assertOk();
        $this->get(route('shop.category', 'no-such-category'))->assertNotFound();
        $this->get(route('shop.product', $product->slug))->assertOk();
    }

    public function test_load_more_returns_card_html_as_json(): void
    {
        Product::factory()->count(3)->create();

        $this->getJson(route('shop.index', ['partial' => 1]))
            ->assertOk()
            ->assertJsonStructure(['success', 'html', 'next']);
    }

    public function test_product_page_shows_struck_regular_price_and_discount_badge(): void
    {
        $product = $this->product('1000.00', '800.00');

        $this->get(route('shop.product', $product->slug))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('<s class="price__was">', false)
            ->assertSee('৳1,000')
            ->assertSee('৳800')
            ->assertSee('−20%')
            ->assertSee('You save ৳200 (20%)')
            ->assertSee('application/ld+json', false)
            ->assertSee('og:title', false)
            ->assertSee(route('shop.buy-now'), false);
    }

    public function test_product_page_hides_discount_when_prices_are_equal(): void
    {
        $product = $this->product('500.00', '500.00');

        $this->get(route('shop.product', $product->slug))
            ->assertOk()
            ->assertSee('৳500')
            ->assertDontSee('<s class="price__was">', false)
            ->assertDontSee('−0%')
            ->assertDontSee('class="price__save"', false);
    }

    public function test_inactive_or_unknown_products_are_404(): void
    {
        $inactive = Product::factory()->inactive()->create();

        $this->get(route('shop.product', $inactive->slug))->assertNotFound();
        $this->get(route('shop.product', 'does-not-exist'))->assertNotFound();
    }

    public function test_buy_now_adds_to_the_cart_and_redirects_to_checkout(): void
    {
        $product = $this->product();

        $this->post(route('shop.buy-now'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect(route('shop.checkout'));

        $this->get(route('shop.checkout'))->assertOk()->assertSee($product->name)->assertSee('Place order');
    }

    public function test_cart_page_renders_empty_and_filled(): void
    {
        $suggestion = Product::factory()->featured()->create(['name' => 'Suggested Scarf']);

        $this->get(route('shop.cart.index'))->assertOk()->assertSee('Suggested Scarf');

        $this->addToSessionCart($this->product('1000.00', '800.00'), 1);

        $this->get(route('shop.cart.index'))->assertOk()->assertSee('৳800')->assertSee(route('shop.checkout'), false);
    }

    public function test_checkout_renders_with_storefront_layout_and_cod(): void
    {
        $this->addToSessionCart($this->product(), 1);

        $this->get(route('shop.checkout'))
            ->assertOk()
            ->assertSee('name="idempotency_key"', false)
            ->assertSee('inputmode="tel"', false)
            ->assertSee('value="cod"', false)
            ->assertSee('Place order');
    }

    public function test_checkout_hides_cod_when_it_is_disabled(): void
    {
        $this->setting('checkout', 'cod_enabled', false);
        $this->addToSessionCart($this->product(), 1);

        $this->get(route('shop.checkout'))
            ->assertOk()
            ->assertDontSee('value="cod"', false);
    }

    public function test_success_and_tracking_pages_render_for_a_valid_token(): void
    {
        $this->addToSessionCart($this->product('1000.00', '800.00'), 1);
        $this->post(route('shop.checkout.store'), $this->checkoutPayload())->assertRedirect();
        $order = Order::sole();

        $this->get(route('shop.order.success', $order->tracking_token))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee(route('shop.track', $order->tracking_token));

        $this->get(route('shop.track', $order->tracking_token))->assertOk()->assertSee($order->order_number);
        $this->get(route('shop.track.lookup'))->assertOk();
    }

    public function test_static_pages_render_default_text_and_unknown_pages_404(): void
    {
        $this->get(route('shop.page', 'about'))->assertOk()->assertSee('About us');
        $this->get(route('shop.page', 'return-policy'))->assertOk()->assertSee('Return policy');
        $this->get('/page/nope')->assertNotFound();
    }

    public function test_unknown_url_renders_the_storefront_404_page(): void
    {
        $this->get('/this-page-does-not-exist-'.uniqid())
            ->assertNotFound()
            ->assertSee('Back', false);
    }

    public function test_auth_pages_use_the_storefront_layout(): void
    {
        foreach (['login', 'registration', 'forgetMyPass'] as $name) {
            $this->get(route($name))->assertOk()->assertSee('id="sf-config"', false)->assertDontSee('bootstrap', false);
        }
    }

    public function test_search_suggest_returns_only_safe_fields(): void
    {
        Product::factory()->priced('1000.00', '800.00', '450.00')->create(['name' => 'Silk Saree Royal', 'sku' => 'SECRET-SKU']);

        $response = $this->getJson(route('shop.search.suggest', ['q' => 'Silk']))->assertOk();

        $item = $response->json('data.0');
        $this->assertSame(
            ['category', 'discount_percentage', 'image', 'name', 'price', 'regular_price', 'url'],
            collect(array_keys($item))->sort()->values()->all()
        );
        $this->assertSame('Silk Saree Royal', $item['name']);
        $this->assertSame(20, $item['discount_percentage']);
        $body = $response->getContent();
        $this->assertStringNotContainsString('450', $body);
        $this->assertStringNotContainsString('SECRET-SKU', $body);
        $this->assertStringNotContainsString('stock', $body);

        $this->getJson(route('shop.search.suggest', ['q' => 'a']))->assertStatus(422);
    }

    public function test_maintenance_mode_shows_the_maintenance_page(): void
    {
        $this->setting('general', 'site_status', 'maintenance');

        $this->get(route('home'))->assertStatus(503);
        $this->get(route('shop.index'))->assertStatus(503);
    }

    public function test_build_manifest_contains_the_storefront_entries(): void
    {
        $manifest = public_path('build/manifest.json');

        if (! is_file($manifest)) {
            $this->markTestSkipped('Run `npm run build` first.');
        }

        $entries = json_decode((string) file_get_contents($manifest), true);
        $this->assertArrayHasKey('resources/storefront/css/app.css', $entries);
        $this->assertArrayHasKey('resources/storefront/js/app.js', $entries);
    }
}
