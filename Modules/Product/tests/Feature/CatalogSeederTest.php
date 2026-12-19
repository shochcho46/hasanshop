<?php

namespace Modules\Product\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Category\Models\Category;
use Modules\Product\Database\Seeders\CatalogSeeder;
use Modules\Product\Models\InventoryMovement;
use Modules\Product\Models\Product;
use Tests\TestCase;

class CatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_catalog_seeds_6_categories_and_24_products_idempotently(): void
    {
        $this->seed(CatalogSeeder::class);
        $this->seed(CatalogSeeder::class);

        $this->assertSame(6, Category::count());
        $this->assertSame(24, Product::count());
        $this->assertSame(Product::where('stock_quantity', '>', 0)->count(), InventoryMovement::where('type', 'initial')->count());
        $this->assertTrue(Product::get()->every(fn (Product $p) => ! $p->selling_price || bccomp($p->selling_price, $p->regular_price, 2) <= 0));
    }
}
