<?php

namespace Modules\Product\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Category\Models\Category;
use Modules\Product\Models\Product;
use Modules\Product\Services\CatalogService;
use Modules\Product\Services\ProductService;
use Tests\TestCase;

class CatalogServiceTest extends TestCase
{
    use RefreshDatabase;

    private CatalogService $catalog;

    protected function setUp(): void
    {
        parent::setUp();
        $this->catalog = app(CatalogService::class);
    }

    public function test_listing_returns_only_active_products_in_active_categories(): void
    {
        $visible = Product::factory()->create();
        Product::factory()->inactive()->create();
        Product::factory()->for(Category::factory()->inactive())->create();
        $trashedCategory = Category::factory()->create();
        Product::factory()->for($trashedCategory)->create();
        $trashedCategory->delete();
        Product::factory()->create()->delete();

        $this->assertSame([$visible->id], $this->catalog->forListing()->pluck('id')->all());
    }

    public function test_listing_filters_and_sorts(): void
    {
        $phones = Category::factory()->create(['slug' => 'phones']);
        $cheap = Product::factory()->for($phones)->priced('100.00', '100.00')->create(['name' => 'Cheap Phone', 'sold_count' => 5]);
        $mid = Product::factory()->for($phones)->priced('600.00', '500.00')->create(['name' => 'Mid Phone', 'sold_count' => 50]);
        $pricey = Product::factory()->for($phones)->priced('2000.00', '1500.50')->create(['name' => 'Pricey Phone', 'sold_count' => 1]);
        $other = Product::factory()->priced('300.00', '300.00')->create(['name' => 'Desk Fan']);

        $this->assertSame([$cheap->id, $other->id, $mid->id, $pricey->id], $this->catalog->forListing(['sort' => 'price_asc'])->pluck('id')->all());
        $this->assertSame([$pricey->id, $mid->id, $other->id, $cheap->id], $this->catalog->forListing(['sort' => 'price_desc'])->pluck('id')->all());
        $this->assertSame([$mid->id, $cheap->id], $this->catalog->forListing(['sort' => 'popular'])->take(2)->pluck('id')->all());
        $this->assertSame($other->id, $this->catalog->forListing(['sort' => 'latest'])->first()->id);
        $this->assertSame($other->id, $this->catalog->forListing(['sort' => 'nonsense'])->first()->id);

        $this->assertEqualsCanonicalizing([$cheap->id, $mid->id, $pricey->id], $this->catalog->forListing(['category' => 'phones'])->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$cheap->id, $mid->id, $pricey->id], $this->catalog->forListing(['category' => $phones->id])->pluck('id')->all());
        $this->assertSame([$other->id], $this->catalog->forListing(['q' => 'fan'])->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$other->id, $mid->id], $this->catalog->forListing(['min_price' => '300', 'max_price' => '500'])->pluck('id')->all());
        $this->assertSame([$pricey->id], $this->catalog->forListing(['min_price' => '1500.50'])->pluck('id')->all());
        // Invalid price filters are ignored rather than erroring.
        $this->assertCount(4, $this->catalog->forListing(['min_price' => 'abc', 'max_price' => '1.234']));
    }

    public function test_listing_eager_loads_category_and_media(): void
    {
        Product::factory()->count(3)->create();

        $page = $this->catalog->forListing();

        $this->assertTrue($page->first()->relationLoaded('category'));
        $this->assertTrue($page->first()->relationLoaded('media'));
    }

    public function test_home_sections(): void
    {
        $featured = Product::factory()->featured()->create();
        $best = Product::factory()->create(['sold_count' => 99]);
        $discounted = Product::factory()->priced('1000.00', '500.00')->create();
        Product::factory()->featured()->inactive()->create();

        $this->assertSame([$featured->id], $this->catalog->featured()->pluck('id')->all());
        $this->assertSame([$best->id], $this->catalog->bestSelling()->pluck('id')->all());
        $this->assertSame([$discounted->id], $this->catalog->discounted()->pluck('id')->all());
        $this->assertSame($discounted->id, $this->catalog->latest(1)->first()->id);
    }

    public function test_home_sections_are_cached_and_busted_on_save(): void
    {
        $a = Product::factory()->featured()->create();
        $this->assertSame([$a->id], $this->catalog->featured()->pluck('id')->all());

        // A raw insert bypasses model events, so the cached id list is still served.
        $b = Product::factory()->featured()->make(['category_id' => $a->category_id]);
        DB::table('products')->insert(array_merge($b->getAttributes(), ['created_at' => now(), 'updated_at' => now()]));
        $this->assertSame([$a->id], $this->catalog->featured()->pluck('id')->all());

        // Saving any product busts the cache.
        app(ProductService::class)->toggle($a, 'is_featured');
        $this->assertNotContains($a->id, $this->catalog->featured()->pluck('id')->all());
        $this->assertCount(1, $this->catalog->featured());

        // Saving a category busts it too.
        $c = Product::factory()->featured()->create();
        $c->category->update(['is_active' => false]);
        $this->assertNotContains($c->id, $this->catalog->featured()->pluck('id')->all());
    }

    public function test_find_active_by_slug_or_id(): void
    {
        $product = Product::factory()->create(['slug' => 'blue-kettle']);
        $inactive = Product::factory()->inactive()->create(['slug' => 'old-kettle']);

        $this->assertTrue($this->catalog->findActiveBySlugOrId('blue-kettle')->is($product));
        $this->assertTrue($this->catalog->findActiveBySlugOrId($product->id)->is($product));
        $this->assertTrue($this->catalog->findActiveBySlugOrId((string) $product->id)->is($product));
        $this->assertNull($this->catalog->findActiveBySlugOrId('old-kettle'));
        $this->assertNull($this->catalog->findActiveBySlugOrId($inactive->id));
        $this->assertNull($this->catalog->findActiveBySlugOrId('missing'));
    }
}
