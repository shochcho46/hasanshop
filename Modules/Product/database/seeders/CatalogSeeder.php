<?php

namespace Modules\Product\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Category\Services\CategoryService;
use Modules\Product\Models\Product;
use Modules\Product\Services\ProductService;

/**
 * Demo catalog: 6 categories and 24 products, created through the services (so the initial stock
 * movements exist). Images are the generated placeholders. Idempotent: rows whose slug already exists
 * are skipped.
 *
 * Runs from ProductDatabaseSeeder only in the local environment; call it explicitly elsewhere:
 *   php artisan db:seed --class="Modules\Product\Database\Seeders\CatalogSeeder"
 */
class CatalogSeeder extends Seeder
{
    /**
     * category name => [[product name, regular, selling, cost, stock], ...]
     */
    private const CATALOG = [
        'Men\'s Fashion' => [
            ['Classic Cotton Panjabi', '2200.00', '1790.00', '1100.00', 40],
            ['Slim Fit Denim Jeans', '1850.00', '1850.00', '950.00', 25],
            ['Polo Shirt Navy', '990.00', '790.00', '450.00', 60],
            ['Leather Casual Loafers', '3200.00', '2690.00', '1700.00', 4],
        ],
        'Women\'s Fashion' => [
            ['Printed Cotton Kurti', '1450.00', '1150.00', '620.00', 35],
            ['Silk Blend Saree', '5600.00', '4990.00', '3100.00', 8],
            ['Embroidered Three-Piece', '3400.00', '3400.00', '1900.00', 20],
            ['Everyday Tote Bag', '1200.00', '999.00', '540.00', 0],
        ],
        'Electronics' => [
            ['Wireless Earbuds Pro', '3500.00', '2790.00', '1900.00', 30],
            ['20000mAh Power Bank', '2600.00', '2250.00', '1500.00', 18],
            ['Smart Fitness Band', '2900.00', '2900.00', '1800.00', 3],
            ['Bluetooth Speaker Mini', '1800.00', '1490.00', '900.00', 22],
        ],
        'Home & Kitchen' => [
            ['Non-stick Fry Pan 26cm', '1650.00', '1390.00', '820.00', 15],
            ['Glass Water Bottle Set', '850.00', '850.00', '400.00', 45],
            ['Cotton Bedsheet Double', '2400.00', '1990.00', '1200.00', 12],
            ['LED Desk Lamp', '1500.00', '1250.00', '700.00', 9],
        ],
        'Beauty & Care' => [
            ['Herbal Face Wash', '450.00', '380.00', '190.00', 80],
            ['Aloe Vera Gel 200ml', '520.00', '520.00', '240.00', 50],
            ['Vitamin C Serum', '1300.00', '1050.00', '560.00', 5],
            ['Beard Grooming Kit', '1700.00', '1390.00', '780.00', 14],
        ],
        'Kids & Toys' => [
            ['Wooden Building Blocks', '1200.00', '990.00', '520.00', 20],
            ['Remote Control Car', '2500.00', '2150.00', '1350.00', 7],
            ['Kids Cotton T-Shirt Pack', '950.00', '799.00', '420.00', 30],
            ['Drawing Kit 48 Colours', '780.00', '780.00', '350.00', 2],
        ],
    ];

    public function run(): void
    {
        $categories = app(CategoryService::class);
        $products = app(ProductService::class);
        $sort = 1;
        $productIndex = 0;

        foreach (self::CATALOG as $categoryName => $items) {
            $category = Category::withTrashed()->where('slug', Str::slug($categoryName))->first()
                ?? $categories->create([
                    'name' => $categoryName,
                    'description' => "Demo {$categoryName} products.",
                    'is_active' => true,
                    'sort_order' => $sort,
                ]);
            $sort++;

            foreach ($items as [$name, $regular, $selling, $cost, $stock]) {
                $productIndex++;

                if (Product::withTrashed()->where('slug', Str::slug($name))->exists()) {
                    continue;
                }

                $products->create([
                    'category_id' => $category->id,
                    'name' => $name,
                    'sku' => sprintf('DEMO-%03d', $productIndex),
                    'short_description' => "{$name}: demo product for the HasanShop storefront.",
                    'description' => "{$name}. This is demo catalog data; replace it with your own products.",
                    'regular_price' => $regular,
                    'selling_price' => $selling,
                    'cost_price' => $cost,
                    'track_stock' => true,
                    'stock_quantity' => $stock,
                    'is_active' => true,
                    'is_featured' => $productIndex % 5 === 1,
                ]);
            }
        }
    }
}
