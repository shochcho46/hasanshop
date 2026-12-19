<?php

namespace Modules\Product\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Product\Models\Product;

/**
 * @extends Factory<Product>
 *
 * Note: stock_quantity set here bypasses InventoryService (no movement row). Tests that need the
 * ledger should create the product with stock 0 and call InventoryService::adjust().
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = Str::title($this->faker->unique()->words(3, true));
        $regular = $this->faker->numberBetween(5, 500) * 10;

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'sku' => strtoupper(Str::random(8)),
            'short_description' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'regular_price' => $regular.'.00',
            'selling_price' => $regular.'.00',
            'cost_price' => intdiv($regular * 6, 10).'.00',
            'track_stock' => true,
            'stock_quantity' => 50,
            'low_stock_threshold' => null,
            'is_active' => true,
            'is_featured' => false,
            'sold_count' => 0,
            'views' => 0,
        ];
    }

    /**
     * @param  string  $regular  decimal string
     * @param  string  $selling  decimal string
     */
    public function priced(string $regular, string $selling, string $cost = '0.00'): static
    {
        return $this->state(['regular_price' => $regular, 'selling_price' => $selling, 'cost_price' => $cost]);
    }

    public function stock(int $quantity, bool $tracked = true): static
    {
        return $this->state(['stock_quantity' => $quantity, 'track_stock' => $tracked]);
    }

    public function untracked(): static
    {
        return $this->state(['track_stock' => false]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
