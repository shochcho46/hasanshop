<?php

namespace Modules\Storefront\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Product\Models\Product;
use Tests\TestCase;

/** Parallax upgrade: server-rendered hooks for the motion layer; every page still works without it. */
class ParallaxUpgradeTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_listing_pages_render_the_parallax_banner_and_card_cascade_hooks(): void
    {
        $category = Category::factory()->create(['name' => 'Lamps']);
        Product::factory()->for($category)->create(['name' => 'Moon Lamp']);

        $this->get(route('shop.category', $category->slug))->assertOk()
            ->assertSee('data-page="shop"', false)
            ->assertSee('data-backdrop', false)
            ->assertSee('data-filterbar', false)
            ->assertSee('data-stagger', false)
            ->assertSee('Moon Lamp');
    }

    public function test_product_page_carries_price_count_and_rail_hooks_with_the_real_price_text(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->priced('1000.00', '800.00')->for($category)->create();
        Product::factory()->count(2)->for($category)->create();

        $this->get(route('shop.product', $product->slug))->assertOk()
            ->assertSee('data-count="800.00" data-count-from="1000.00"', false)
            ->assertSee('৳800')
            ->assertSee('You save ৳200 (20%)')
            ->assertSee('data-drag-rail', false)
            ->assertSee('data-buybar', false);
    }

    public function test_cart_checkout_success_and_tracking_hooks(): void
    {
        $product = $this->product();
        $this->post(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->get(route('shop.cart.index'))->assertOk()->assertSee('data-enter="children"', false)->assertSee('data-count="800.00"', false);
        $this->get(route('shop.checkout'))->assertOk()
            ->assertSee('data-page="checkout"', false)
            ->assertSee('class="panel rise"', false)
            ->assertSee('name="idempotency_key"', false);

        $order = $this->placeOrder([[$this->product(), 1]]);
        $this->get(route('shop.track', $order->tracking_token))->assertOk()
            ->assertSee('data-timeline-draw', false)
            ->assertSee($order->order_number);
    }

    public function test_head_sets_the_motion_gate_only_when_motion_is_allowed(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertSee("c.add('motion-pending')", false);
    }

    public function test_build_ships_gsap_only_in_the_lazy_motion_chunk(): void
    {
        $manifestPath = public_path('build/manifest.json');
        if (! is_file($manifestPath)) {
            $this->markTestSkipped('No Vite build present.');
        }
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $entry = $manifest['resources/storefront/js/app.js'] ?? null;

        $this->assertNotNull($entry);
        $this->assertContains('resources/storefront/js/motion.js', $entry['dynamicImports'] ?? []);
        $this->assertStringNotContainsString('ScrollTrigger', (string) file_get_contents(public_path('build/'.$entry['file'])));
    }
}
