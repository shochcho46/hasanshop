<?php

namespace Modules\Category\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Modules\Category\Models\Category;
use Modules\Product\Models\Product;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: admin category pages, the optional Bangla fields, flash messages and the API. */
class BanglaCategoryAdminTest extends I18nTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Storage::fake('public');
    }

    private function admin(): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['categories.view', 'categories.create', 'categories.edit', 'categories.delete', 'products.view']);

        return $admin;
    }

    public function test_category_list_renders_in_bangla_with_bangla_names_and_digits(): void
    {
        $category = Category::factory()->create(['name' => 'Gadgets', 'name_bn' => 'গ্যাজেট']);
        Product::factory()->count(12)->create(['category_id' => $category->id]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.categories.index').'?lang=bn')
            ->assertOk()
            ->assertSee('ক্যাটাগরি')
            ->assertSee('নতুন ক্যাটাগরি')
            ->assertSee('দেখানোর ক্রম')
            ->assertSee('গ্যাজেট')
            ->assertSee('>১২</a>', false)
            ->assertSee('data-count="12"', false)
            ->assertDontSee('Display order')
            ->assertDontSee('New category');
    }

    public function test_form_has_the_bangla_section_and_saves_bangla_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get(route('admin.categories.create').'?lang=bn')
            ->assertOk()
            ->assertSee('বাংলা (ঐচ্ছিক) / Bangla (optional)')
            ->assertSee('বাংলায় নাম')
            ->assertSee('name="name_bn"', false)
            ->assertSee('name="description_bn"', false)
            ->assertDontSee('Create category');

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.categories.store'), [
                'name' => 'Home Decor',
                'name_bn' => 'ঘর সাজানো',
                'description' => 'Things for the home.',
                'description_bn' => 'ঘরের জন্য সুন্দর জিনিস।',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('message', '"Home Decor" ক্যাটাগরি তৈরি হয়েছে।');

        $category = Category::query()->where('slug', 'home-decor')->firstOrFail();
        $this->assertSame('ঘর সাজানো', $category->name_bn);
        $this->assertSame('ঘরের জন্য সুন্দর জিনিস।', $category->description_bn);

        $this->actingAs($admin, 'admin')->put(route('admin.categories.update', $category), [
            'name' => 'Home Decor',
            'name_bn' => str_repeat('ক', 121),
        ])->assertSessionHasErrors('name_bn');

        $this->actingAs($admin, 'admin')->put(route('admin.categories.update', $category), [
            'name' => 'Home Decor',
            'name_bn' => '',
        ])->assertSessionHasNoErrors();
        $this->assertNull($category->fresh()->name_bn);
    }

    public function test_delete_with_products_error_is_bangla(): void
    {
        $category = Category::factory()->create();
        Product::factory()->count(3)->create(['category_id' => $category->id]);

        $this->actingAs($this->admin(), 'admin')->withSession(['locale' => 'bn'])
            ->delete(route('admin.categories.destroy', $category))
            ->assertSessionHasErrors(['reassign_to' => 'এই ক্যাটাগরিতে এখনো ৩ টি পণ্য আছে। মুছে ফেলার আগে পণ্যগুলো অন্য ক্যাটাগরিতে সরান।']);
    }

    public function test_api_follows_accept_language(): void
    {
        Category::factory()->create(['name' => 'Gadgets', 'name_bn' => 'গ্যাজেট', 'description' => 'Tech', 'description_bn' => 'প্রযুক্তি']);

        $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('message', 'ক্যাটাগরি লোড হয়েছে।')
            ->assertJsonPath('data.0.name', 'গ্যাজেট')
            ->assertJsonPath('data.0.description', 'প্রযুক্তি')
            ->assertJsonPath('data.0.name_bn', 'গ্যাজেট');

        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('message', 'Categories loaded.')
            ->assertJsonPath('data.0.name', 'Gadgets');
    }
}
