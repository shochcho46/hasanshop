<?php

namespace Modules\Product\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Category\Models\Category;
use Modules\Product\Models\Product;
use Tests\TestCase;

/** SPEC P18 #1 and #20: public catalog API (products, categories, search). */
class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_list_is_paginated_filtered_and_has_no_private_fields(): void
    {
        $bags = Category::factory()->create(['name' => 'Bags', 'slug' => 'bags']);
        $shoes = Category::factory()->create(['name' => 'Shoes', 'slug' => 'shoes']);
        Product::factory()->priced('1000.00', '800.00', '450.00')->stock(10)->create(['category_id' => $bags->id, 'name' => 'Leather Tote']);
        Product::factory()->priced('500.00', '500.00', '200.00')->stock(10)->create(['category_id' => $shoes->id, 'name' => 'Canvas Sneaker']);
        Product::factory()->inactive()->create(['category_id' => $bags->id, 'name' => 'Hidden Bag']);

        $response = $this->getJson('/api/v1/products')->assertOk();
        $response->assertJsonPath('success', true)
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.per_page', 20)
            ->assertJsonStructure(['data' => [['id', 'name', 'slug', 'category' => ['id', 'name', 'slug'], 'regular_price', 'selling_price', 'discount_amount', 'discount_percentage', 'has_discount', 'availability' => ['status', 'label', 'purchasable'], 'images' => ['thumb', 'card', 'large']]]]);

        $json = $response->getContent();
        $this->assertStringNotContainsString('cost_price', $json);
        $this->assertStringNotContainsString('450.00', $json);
        $this->assertStringNotContainsString('Hidden Bag', $json);
        $this->assertStringNotContainsString('stock_quantity', $json);

        foreach ($response->json('data') as $product) {
            $this->assertIsInt($product['discount_percentage']);
            $this->assertIsString($product['selling_price']);
            $this->assertStringStartsWith('http', $product['images']['card']);
        }

        $this->getJson('/api/v1/products?category_id='.$shoes->id)
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.name', 'Canvas Sneaker')
            ->assertJsonPath('data.0.discount_percentage', 0)
            ->assertJsonPath('data.0.has_discount', false);

        $this->getJson('/api/v1/products?sort=price_asc')->assertJsonPath('data.0.name', 'Canvas Sneaker');
        $this->getJson('/api/v1/products?sort=price_desc')->assertJsonPath('data.0.name', 'Leather Tote');
        $this->getJson('/api/v1/products?min_price=600&max_price=900')->assertJsonPath('meta.pagination.total', 1);
        $this->getJson('/api/v1/products?q=tote')->assertJsonPath('data.0.name', 'Leather Tote');
        $this->getJson('/api/v1/products?per_page=1&page=2')->assertJsonPath('meta.pagination.current_page', 2)->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/products?per_page=51&sort=cheapest&min_price=-1')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page', 'sort', 'min_price']);
    }

    public function test_product_detail_by_id_or_slug(): void
    {
        $product = Product::factory()->priced('1500.00', '1200.00', '700.00')->stock(3)->create(['name' => 'Silk Scarf']);
        Product::factory()->inactive()->create(['slug' => 'secret-item']);

        $byId = $this->getJson('/api/v1/products/'.$product->id)->assertOk();
        $byId->assertJsonPath('data.id', $product->id)
            ->assertJsonPath('data.discount_amount', '300.00')
            ->assertJsonPath('data.discount_percentage', 20)
            ->assertJsonStructure(['data' => ['description', 'gallery', 'max_quantity', 'availability' => ['quantity']]]);
        $this->assertStringNotContainsString('cost_price', $byId->getContent());
        $this->assertStringNotContainsString('700.00', $byId->getContent());

        $this->getJson('/api/v1/products/'.$product->slug)->assertOk()->assertJsonPath('data.id', $product->id);

        $this->getJson('/api/v1/products/secret-item')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Resource not found.']);
        $this->getJson('/api/v1/products/999999')->assertNotFound();
    }

    public function test_image_urls_are_absolute_and_use_conversions(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $product->addMedia(UploadedFile::fake()->image('photo.jpg', 1800, 1200))->toMediaCollection('main');

        $images = $this->getJson('/api/v1/products/'.$product->id)->assertOk()->json('data.images');

        foreach (['thumb', 'card', 'large'] as $conversion) {
            $this->assertStringStartsWith('http', $images[$conversion]);
            $this->assertStringContainsString('-'.$conversion.'.webp', $images[$conversion]);
        }
    }

    public function test_categories_and_category_products(): void
    {
        $bags = Category::factory()->create(['name' => 'Bags', 'slug' => 'bags']);
        $hidden = Category::factory()->inactive()->create(['slug' => 'hidden']);
        Product::factory()->count(2)->create(['category_id' => $bags->id]);
        Product::factory()->create(['category_id' => $hidden->id]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'bags')
            ->assertJsonPath('data.0.products_count', 2);

        $this->getJson("/api/v1/categories/{$bags->id}/products")
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.category.slug', 'bags');

        $this->getJson('/api/v1/categories/bags/products?per_page=1')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/categories/{$hidden->id}/products")->assertNotFound();
        $this->getJson('/api/v1/categories/nope/products')->assertNotFound();
    }

    public function test_search_requires_two_characters(): void
    {
        Product::factory()->create(['name' => 'Bamboo Lamp']);
        Product::factory()->create(['name' => 'Desk Chair']);

        $this->getJson('/api/v1/search')->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/api/v1/search?q=a')->assertUnprocessable()->assertJsonValidationErrors('q');

        $this->getJson('/api/v1/search?q=lamp')
            ->assertOk()
            ->assertJsonPath('meta.query', 'lamp')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.name', 'Bamboo Lamp');
    }

    public function test_public_catalog_endpoints_are_rate_limited(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/v1/categories');
        }

        $this->getJson('/api/v1/categories')->assertStatus(429)->assertJsonPath('success', false);
    }
}
