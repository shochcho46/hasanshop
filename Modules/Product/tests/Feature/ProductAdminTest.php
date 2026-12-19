<?php

namespace Modules\Product\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Category\Models\Category;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Models\InventoryMovement;
use Modules\Product\Models\Product;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class ProductAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Storage::fake('public');
    }

    private function manager(array $permissions = ['products.view', 'products.create', 'products.edit', 'products.delete', 'inventory.view']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    private function payload(Category $category, array $overrides = []): array
    {
        return array_merge([
            'name' => 'Cotton Panjabi',
            'category_id' => $category->id,
            'short_description' => 'Soft cotton.',
            'description' => 'A long description.',
            'regular_price' => '1000',
            'selling_price' => '800',
            'cost_price' => '450.50',
            'track_stock' => '1',
            'stock_quantity' => '12',
            'is_active' => '1',
            'is_featured' => '0',
        ], $overrides);
    }

    public function test_admin_creates_a_product_with_images_through_the_form(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->manager(), 'admin')->post(route('admin.products.store'), $this->payload($category, [
            'main_image' => UploadedFile::fake()->image('main.jpg', 1000, 800),
            'gallery' => [UploadedFile::fake()->image('g1.png', 600, 600), UploadedFile::fake()->image('g2.webp', 600, 600)],
        ]));

        $response->assertRedirect(route('admin.products.index'));
        $response->assertSessionHas('alert-type', 'success');

        $product = Product::firstWhere('name', 'Cotton Panjabi');
        $this->assertNotNull($product);
        $this->assertSame('cotton-panjabi', $product->slug);
        $this->assertSame('1000.00', $product->regular_price);
        $this->assertSame('800.00', $product->selling_price);
        $this->assertSame('450.50', $product->cost_price);
        $this->assertSame('200.00', $product->discount_amount);
        $this->assertSame(20, $product->discount_percentage);
        $this->assertSame(12, $product->stock_quantity);

        $movement = InventoryMovement::where('product_id', $product->id)->sole();
        $this->assertSame(InventoryMovementType::Initial, $movement->type);
        $this->assertSame(12, $movement->quantity_change);

        $main = $product->getFirstMedia('main');
        $this->assertNotNull($main);
        Storage::disk('public')->assertExists($main->getPathRelativeToRoot());
        $this->assertTrue($main->hasGeneratedConversion('thumb'));
        $this->assertTrue($main->hasGeneratedConversion('card'));
        $this->assertStringEndsWith('.webp', $main->getPathRelativeToRoot('thumb'));
        Storage::disk('public')->assertExists($main->getPathRelativeToRoot('thumb'));
        $this->assertCount(2, $product->getMedia('gallery'));
        $this->assertStringContainsString('.webp', $product->imageUrl('card'));
    }

    public function test_selling_price_above_regular_is_rejected(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->manager(), 'admin')
            ->from(route('admin.products.create'))
            ->post(route('admin.products.store'), $this->payload($category, ['regular_price' => '500', 'selling_price' => '600']))
            ->assertRedirect(route('admin.products.create'))
            ->assertSessionHasErrors('selling_price');

        $this->actingAs($this->manager(), 'admin')
            ->postJson(route('admin.products.store'), $this->payload($category, ['regular_price' => '500', 'selling_price' => '600']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('selling_price');

        $this->assertSame(0, Product::count());
    }

    public function test_price_validation_rules(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->manager(), 'admin')
            ->postJson(route('admin.products.store'), $this->payload($category, [
                'regular_price' => '10.555', 'selling_price' => '-1', 'cost_price' => 'abc',
                'main_image' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['regular_price', 'selling_price', 'cost_price', 'main_image']);
    }

    public function test_admin_without_permission_gets_403_on_create(): void
    {
        $viewer = $this->manager(['products.view']);
        $category = Category::factory()->create();

        $this->actingAs($viewer, 'admin')->get(route('admin.products.create'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.products.store'), $this->payload($category))->assertForbidden();
        $this->assertSame(0, Product::count());
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.products.index'))->assertRedirect(route('adminLogin'));
    }

    public function test_index_create_and_edit_pages_render(): void
    {
        $admin = $this->manager();
        $discounted = Product::factory()->priced('1000.00', '750.00')->create(['name' => 'Discounted Lamp']);
        Product::factory()->stock(0)->create(['name' => 'Empty Shelf']);

        $this->actingAs($admin, 'admin')->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Discounted Lamp')
            ->assertSee('-25%')
            ->assertSee('Out of stock')
            ->assertSee(route('admin.products.create'));

        $this->actingAs($admin, 'admin')->get(route('admin.products.create'))->assertOk()->assertSee('Regular price')->assertSee('Track stock');
        $this->actingAs($admin, 'admin')->get(route('admin.products.edit', $discounted))->assertOk()->assertSee('Discounted Lamp');
    }

    public function test_stock_fields_are_hidden_when_inventory_is_disabled(): void
    {
        app(SettingService::class)->set('inventory', 'enabled', false);

        $this->actingAs($this->manager(), 'admin')->get(route('admin.products.create'))
            ->assertOk()
            ->assertDontSee('Quantity in stock');
    }

    public function test_index_filters_by_search_category_status_and_stock(): void
    {
        $admin = $this->manager();
        $shoes = Category::factory()->create(['name' => 'Shoes']);
        Product::factory()->for($shoes)->create(['name' => 'Red Sneaker']);
        Product::factory()->create(['name' => 'Blue Shirt']);
        Product::factory()->inactive()->create(['name' => 'Hidden Hat']);
        Product::factory()->stock(1)->create(['name' => 'Last Mug']);

        $this->actingAs($admin, 'admin')->get(route('admin.products.index', ['q' => 'sneak']))
            ->assertOk()->assertSee('Red Sneaker')->assertDontSee('Blue Shirt');
        $this->actingAs($admin, 'admin')->get(route('admin.products.index', ['category' => $shoes->id]))
            ->assertOk()->assertSee('Red Sneaker')->assertDontSee('Blue Shirt');
        $this->actingAs($admin, 'admin')->get(route('admin.products.index', ['status' => 'inactive']))
            ->assertOk()->assertSee('Hidden Hat')->assertDontSee('Red Sneaker');
        $this->actingAs($admin, 'admin')->get(route('admin.products.index', ['stock' => 'low_stock']))
            ->assertOk()->assertSee('Last Mug')->assertDontSee('Red Sneaker');
    }

    public function test_update_records_a_correction_when_quantity_changes(): void
    {
        $product = Product::factory()->stock(10)->create();

        $this->actingAs($this->manager(), 'admin')
            ->put(route('admin.products.update', $product), $this->payload($product->category, [
                'name' => 'Renamed', 'stock_quantity' => '7', 'regular_price' => '900', 'selling_price' => '900',
            ]))
            ->assertRedirect(route('admin.products.edit', $product));

        $product->refresh();
        $this->assertSame('Renamed', $product->name);
        $this->assertSame(7, $product->stock_quantity);
        $this->assertFalse($product->has_discount);
        $movement = InventoryMovement::where('product_id', $product->id)->sole();
        $this->assertSame(InventoryMovementType::Correction, $movement->type);
        $this->assertSame(-3, $movement->quantity_change);
    }

    public function test_update_can_replace_main_image_and_remove_gallery_images(): void
    {
        $admin = $this->manager();
        $category = Category::factory()->create();
        $this->actingAs($admin, 'admin')->post(route('admin.products.store'), $this->payload($category, [
            'main_image' => UploadedFile::fake()->image('a.jpg', 500, 500),
            'gallery' => [UploadedFile::fake()->image('g.jpg', 300, 300)],
        ]));
        $product = Product::sole();
        $oldMain = $product->getFirstMedia('main');
        $galleryId = $product->getFirstMedia('gallery')->id;

        $this->actingAs($admin, 'admin')->put(route('admin.products.update', $product), $this->payload($category, [
            'main_image' => UploadedFile::fake()->image('b.png', 500, 500),
            'remove_gallery' => [$galleryId],
        ]))->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertNotSame($oldMain->id, $product->getFirstMedia('main')->id);
        $this->assertSame('b.png', $product->getFirstMedia('main')->file_name);
        $this->assertCount(0, $product->getMedia('gallery'));
    }

    public function test_toggle_duplicate_and_soft_delete(): void
    {
        $admin = $this->manager();
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($admin, 'admin')->patch(route('admin.products.toggle', [$product, 'active']))->assertRedirect();
        $this->assertFalse($product->fresh()->is_active);
        $this->actingAs($admin, 'admin')->patch(route('admin.products.toggle', [$product, 'featured']))->assertRedirect();
        $this->assertTrue($product->fresh()->is_featured);

        $this->actingAs($admin, 'admin')->post(route('admin.products.duplicate', $product))->assertRedirect();
        $copy = Product::whereKeyNot($product->id)->sole();
        $this->assertFalse($copy->is_active);
        $this->assertSame(0, $copy->stock_quantity);
        $this->assertNull($copy->sku);
        $this->assertNotSame($product->slug, $copy->slug);

        $this->actingAs($admin, 'admin')->delete(route('admin.products.destroy', $product))->assertRedirect(route('admin.products.index'));
        $this->assertSoftDeleted($product);
    }

    public function test_product_without_image_uses_placeholder_svg(): void
    {
        $product = Product::factory()->create(['name' => 'Zebra Mug']);

        $this->assertStringContainsString('/media/placeholder.svg', $product->imageUrl());

        $this->get($product->imageUrl())
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml')
            ->assertSee('ZE', false);
    }

    public function test_sidebar_shows_catalog_links_only_with_permissions(): void
    {
        $this->actingAs($this->manager(['products.view', 'inventory.view']), 'admin')
            ->get(route('admin.products.index'))
            ->assertSee(route('admin.inventory.index'))
            ->assertDontSee(route('admin.categories.index'));
    }
}
