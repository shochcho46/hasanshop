<?php

namespace Modules\Product\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Product\Database\Seeders\ShowcaseCatalogSeeder;
use Modules\Product\Models\InventoryMovement;
use Modules\Product\Models\Product;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class ShowcaseCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_bundled_images_exist_for_every_category_and_product(): void
    {
        foreach (ShowcaseCatalogSeeder::catalog() as $category) {
            $dir = Str::slug($category['name']);
            $this->assertFileExists(ShowcaseCatalogSeeder::imagePath("{$dir}/category.jpg"));

            foreach ($category['products'] as $product) {
                $slug = Str::slug($product['name']);

                foreach (['main', '1', '2'] as $suffix) {
                    $this->assertFileExists(ShowcaseCatalogSeeder::imagePath("{$dir}/{$slug}-{$suffix}.jpg"));
                }
            }
        }

        $this->assertFileExists(ShowcaseCatalogSeeder::imagePath('CREDITS.md'));
    }

    public function test_seeds_two_categories_and_ten_products_with_images_idempotently(): void
    {
        $this->seed(ShowcaseCatalogSeeder::class);

        $this->assertSame(2, Category::count());
        $this->assertSame(10, Product::count());
        $this->assertSame(['smart-gadgets', 'urban-fashion'], Category::orderBy('sort_order')->pluck('slug')->all());
        $this->assertSame(5, Product::whereHas('category', fn ($q) => $q->where('slug', 'smart-gadgets'))->count());

        $this->assertSame(2, Media::where('collection_name', 'image')->count());
        $this->assertSame(10, Media::where('collection_name', 'main')->count());
        $this->assertSame(20, Media::where('collection_name', 'gallery')->count());

        Product::with('media')->get()->each(function (Product $product) {
            $this->assertNotNull($product->getFirstMedia('main'), $product->name);
            $this->assertCount(2, $product->getMedia('gallery'), $product->name);
            $this->assertNotEmpty($product->sku);
            $this->assertNotEmpty($product->short_description);
            $this->assertGreaterThanOrEqual(3, substr_count($product->description, "\n\n"));
            $this->assertTrue($product->track_stock && $product->is_active);
            $this->assertLessThanOrEqual(0, bccomp($product->selling_price, $product->regular_price, 2));
            $this->assertSame(-1, bccomp($product->cost_price, $product->selling_price, 2));
            Storage::disk('public')->assertExists($product->getFirstMedia('main')->getPathRelativeToRoot());
        });

        $discounted = Product::whereColumn('selling_price', '<', 'regular_price')->count();
        $this->assertSame(7, $discounted);
        $this->assertSame(3, Product::whereColumn('selling_price', '=', 'regular_price')->count());
        $this->assertTrue(Product::where('stock_quantity', '<=', 5)->exists());
        $this->assertSame(10, InventoryMovement::where('type', 'initial')->count());

        $this->seed(ShowcaseCatalogSeeder::class);

        $this->assertSame(2, Category::count());
        $this->assertSame(10, Product::count());
        $this->assertSame(32, Media::count());
        $this->assertSame(10, InventoryMovement::count());
    }
}
