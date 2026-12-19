<?php

namespace Modules\Category\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Category\Exceptions\CategoryHasProductsException;
use Modules\Category\Models\Category;
use Modules\Category\Services\CategoryService;
use Modules\Product\Models\Product;
use Tests\TestCase;

class CategoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Storage::fake('public');
    }

    private function admin(array $permissions = ['categories.view', 'categories.create', 'categories.edit', 'categories.delete', 'products.view']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    public function test_pages_render(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create(['name' => 'Gadgets']);
        Product::factory()->count(3)->for($category)->create();

        $this->actingAs($admin, 'admin')->get(route('admin.categories.index'))
            ->assertOk()
            ->assertSee('Gadgets')
            ->assertSee(route('admin.products.index', ['category' => $category->id]), false)
            ->assertSee('data-count="3"', false);
        $this->actingAs($admin, 'admin')->get(route('admin.categories.create'))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.categories.edit', $category))->assertOk()->assertSee('Gadgets');
    }

    public function test_create_with_image_and_auto_slug(): void
    {
        $this->actingAs($this->admin(), 'admin')->post(route('admin.categories.store'), [
            'name' => 'Home & Living',
            'description' => 'All for home',
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('cat.png', 400, 400),
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::sole();
        $this->assertSame('home-living', $category->slug);
        $this->assertTrue($category->is_active);
        $this->assertNotNull($category->getFirstMedia('image'));

        // Duplicate names get a unique slug.
        $this->actingAs($this->admin(), 'admin')->post(route('admin.categories.store'), ['name' => 'Home & Living']);
        $this->assertSame('home-living-2', Category::latest('id')->first()->slug);
    }

    public function test_validation(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->postJson(route('admin.categories.store'), ['name' => '', 'sort_order' => -1, 'image' => UploadedFile::fake()->create('x.pdf', 5, 'application/pdf')])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'sort_order', 'image']);
    }

    public function test_delete_with_products_is_blocked(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(2)->for($category)->create();

        $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.categories.index'))
            ->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHasErrors('reassign_to');

        $this->assertNotSoftDeleted($category);
        $this->assertSame(2, Product::where('category_id', $category->id)->count());

        $this->expectException(CategoryHasProductsException::class);
        app(CategoryService::class)->delete($category);
    }

    public function test_delete_with_reassign_moves_products(): void
    {
        $old = Category::factory()->create();
        $new = Category::factory()->create();
        $products = Product::factory()->count(3)->for($old)->create();
        $products->first()->delete(); // trashed products move too

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.categories.destroy', $old), ['reassign_to' => $new->id])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('alert-type', 'success');

        $this->assertSoftDeleted($old);
        $this->assertSame(3, Product::withTrashed()->where('category_id', $new->id)->count());
        $this->assertSame(0, Product::withTrashed()->where('category_id', $old->id)->count());
    }

    public function test_cannot_reassign_to_itself(): void
    {
        $category = Category::factory()->create();
        Product::factory()->for($category)->create();

        $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.categories.destroy', $category), ['reassign_to' => $category->id])
            ->assertSessionHasErrors('reassign_to');

        $this->assertNotSoftDeleted($category);
    }

    public function test_empty_category_deletes_without_reassign(): void
    {
        $category = Category::factory()->create();

        $this->actingAs($this->admin(), 'admin')->delete(route('admin.categories.destroy', $category))->assertRedirect();

        $this->assertSoftDeleted($category);
    }

    public function test_toggle_sort_and_search(): void
    {
        $admin = $this->admin();
        $a = Category::factory()->create(['name' => 'Alpha Things', 'is_active' => true]);
        Category::factory()->create(['name' => 'Beta Stuff']);

        $this->actingAs($admin, 'admin')->patch(route('admin.categories.toggle', $a))->assertRedirect();
        $this->assertFalse($a->fresh()->is_active);

        $this->actingAs($admin, 'admin')->patch(route('admin.categories.sort', $a), ['sort_order' => 42])->assertRedirect();
        $this->assertSame(42, $a->fresh()->sort_order);

        // (The delete modal lists every category, so check the table rows via view data.)
        $listed = fn ($page) => $page->pluck('name')->all() === ['Alpha Things'];
        $this->actingAs($admin, 'admin')->get(route('admin.categories.index', ['q' => 'alpha']))
            ->assertOk()->assertViewHas('categories', $listed);
        $this->actingAs($admin, 'admin')->get(route('admin.categories.index', ['status' => 'inactive']))
            ->assertOk()->assertViewHas('categories', $listed);
    }

    public function test_permissions_are_enforced(): void
    {
        $viewer = $this->admin(['categories.view']);
        $category = Category::factory()->create();

        $this->actingAs($viewer, 'admin')->get(route('admin.categories.index'))->assertOk()->assertDontSee(route('admin.categories.create'));
        $this->actingAs($viewer, 'admin')->get(route('admin.categories.create'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.categories.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($viewer, 'admin')->put(route('admin.categories.update', $category), ['name' => 'X'])->assertForbidden();
        $this->actingAs($viewer, 'admin')->delete(route('admin.categories.destroy', $category))->assertForbidden();
        $this->actingAs($this->admin([]), 'admin')->get(route('admin.categories.index'))->assertForbidden();
    }

    public function test_update_changes_fields_and_removes_image(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin')->post(route('admin.categories.store'), [
            'name' => 'Toys', 'image' => UploadedFile::fake()->image('t.jpg', 200, 200),
        ]);
        $category = Category::sole();

        $this->actingAs($admin, 'admin')->put(route('admin.categories.update', $category), [
            'name' => 'Kids Toys', 'slug' => 'kids-toys', 'is_active' => '0', 'sort_order' => 3, 'remove_image' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('Kids Toys', $category->name);
        $this->assertSame('kids-toys', $category->slug);
        $this->assertFalse($category->is_active);
        $this->assertSame(3, $category->sort_order);
        $this->assertNull($category->getFirstMedia('image'));
    }
}
