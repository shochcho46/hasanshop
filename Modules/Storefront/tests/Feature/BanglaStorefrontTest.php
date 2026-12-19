<?php

namespace Modules\Storefront\Tests\Feature;

use Modules\Category\Models\Category;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Product\Models\Product;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: the storefront pages in Bangla (?lang=bn / session locale), with Bangla digits and content. */
class BanglaStorefrontTest extends I18nTestCase
{
    use OrderTestHelpers;

    private function catalog(): array
    {
        $category = Category::factory()->create(['name' => 'Kitchen', 'name_bn' => 'রান্নাঘর']);
        $product = Product::factory()->featured()->priced('1200.00', '1000.00')->stock(25)->for($category)
            ->create(['name' => 'Copper Pan', 'name_bn' => 'তামার প্যান', 'short_description' => 'Heavy copper pan.', 'short_description_bn' => 'ভারী তামার প্যান।', 'description' => 'Great for curries.', 'description_bn' => 'তরকারির জন্য দারুণ।']);

        return [$category, $product];
    }

    public function test_home_in_bangla_uses_bangla_ui_content_digits_and_font(): void
    {
        [, $product] = $this->catalog();

        $this->get(route('home', ['lang' => 'bn']))
            ->assertOk()
            ->assertSee('<html lang="bn"', false)
            ->assertSee('Hind+Siliguri', false)
            ->assertSee('"locale":"bn"', false)
            ->assertSee('কেনাকাটা শুরু করুন')
            ->assertSee('ক্যাটাগরি অনুযায়ী কিনুন')
            ->assertSee('ক্যাশ অন ডেলিভারি')
            ->assertSee('তামার প্যান')
            ->assertSee('রান্নাঘর')
            ->assertSee('৳১,০০০')
            ->assertSee('৳১,২০০')
            ->assertSee(route('locale.switch', 'en'), false)
            ->assertDontSee('Start shopping')
            ->assertDontSee('Shop by category')
            ->assertDontSee('Track an order')
            ->assertDontSee('Copper Pan')
            ->assertDontSee('৳1,000');
    }

    public function test_english_stays_the_default(): void
    {
        $this->catalog();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Start shopping')
            ->assertSee('Copper Pan')
            ->assertSee('৳1,000')
            ->assertDontSee('Hind+Siliguri', false)
            ->assertDontSee('কেনাকাটা শুরু করুন');
    }

    public function test_listing_and_category_pages_in_bangla(): void
    {
        [$category] = $this->catalog();

        $this->withSession(['locale' => 'bn'])->get(route('shop.index'))
            ->assertOk()
            ->assertSee('সব পণ্য')
            ->assertSee('১ টি পণ্য')
            ->assertSee('নতুন আগে')
            ->assertSee('ফিল্টার ও সাজান')
            ->assertDontSee('Filter &amp; sort', false)
            ->assertDontSee('Price: low to high');

        $this->withSession(['locale' => 'bn'])->get(route('shop.category', $category->slug))
            ->assertOk()
            ->assertSee('রান্নাঘর')
            ->assertSee('তামার প্যান');

        $this->withSession(['locale' => 'bn'])->get(route('shop.search', ['q' => 'Copper']))
            ->assertOk()
            ->assertSee('“Copper”-এর ফলাফল')
            ->assertSee('তামার প্যান');
    }

    public function test_product_page_in_bangla_shows_bangla_content_and_keeps_sku_and_inputs_in_english(): void
    {
        [, $product] = $this->catalog();
        $product->update(['sku' => 'PAN-2026']);

        $this->get(route('shop.product', ['slug' => $product->slug, 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('তামার প্যান')
            ->assertSee('ভারী তামার প্যান।')
            ->assertSee('তরকারির জন্য দারুণ।')
            ->assertSee('কার্টে যোগ করুন')
            ->assertSee('এখনই কিনুন')
            ->assertSee('৳১,০০০')
            ->assertSee('আপনার সাশ্রয় ৳২০০ (১৭%)')
            ->assertSee('SKU: PAN-2026')
            ->assertSee('name="product_id" value="'.$product->id.'"', false)
            ->assertDontSee('Add to cart')
            ->assertDontSee('Buy now')
            ->assertDontSee('Heavy copper pan.');
    }

    public function test_search_suggestions_in_bangla(): void
    {
        $this->catalog();

        $this->withSession(['locale' => 'bn'])->getJson(route('shop.search.suggest', ['q' => 'Copper']))
            ->assertOk()
            ->assertJsonPath('message', 'সাজেশন লোড হয়েছে।')
            ->assertJsonPath('data.0.name', 'তামার প্যান')
            ->assertJsonPath('data.0.category', 'রান্নাঘর')
            ->assertJsonPath('data.0.price', '৳১,০০০');
    }

    public function test_layout_has_language_switcher_and_bangla_js_strings(): void
    {
        $response = $this->get(route('shop.index', ['lang' => 'bn']))->assertOk();

        $response->assertSee('locale-switcher', false)
            ->assertSee('hdr__lang--compact', false)
            ->assertSee('আপনার কার্ট খালি।')     // #sf-config i18n for cart.js
            ->assertSee('অর্ডার ট্র্যাক')
            ->assertSee('সব দাম টাকায়')
            ->assertDontSee('Track your order')
            ->assertDontSee('All prices in Taka');
    }
}
