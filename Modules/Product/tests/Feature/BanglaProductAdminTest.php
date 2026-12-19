<?php

namespace Modules\Product\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Modules\Category\Models\Category;
use Modules\Product\Database\Seeders\ShowcaseBanglaSeeder;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Models\Product;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: admin product and inventory pages, the optional Bangla fields, messages and the API. */
class BanglaProductAdminTest extends I18nTestCase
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
        $admin->givePermissionTo(['products.view', 'products.create', 'products.edit', 'products.delete', 'inventory.view', 'inventory.adjust']);

        return $admin;
    }

    private function product(array $attributes = []): Product
    {
        $category = Category::factory()->create(['name' => 'Gadgets', 'name_bn' => 'গ্যাজেট']);

        return Product::factory()->priced('1500.00', '1200.00', '700.00')->stock(25)->create($attributes + [
            'category_id' => $category->id,
            'name' => 'Pulse Watch',
            'name_bn' => 'পালস ঘড়ি',
            'sku' => 'PW-2026',
        ]);
    }

    public function test_product_list_renders_in_bangla_with_bangla_digits(): void
    {
        $this->product();

        $this->actingAs($this->admin(), 'admin')->get(route('admin.products.index').'?lang=bn')
            ->assertOk()
            ->assertSee('নতুন পণ্য')
            ->assertSee('সব ক্যাটাগরি')
            ->assertSee('পালস ঘড়ি')
            ->assertSee('গ্যাজেট')
            ->assertSee('৳১,২০০')
            ->assertSee('৳১,৫০০')
            ->assertSee('-২০%')
            ->assertSee('স্টকে আছে')
            ->assertSee('SKU PW-2026')
            ->assertDontSee('All categories')
            ->assertDontSee('৳1,200')
            ->assertDontSee('In stock');
    }

    public function test_form_has_the_bangla_section_and_saves_bangla_fields(): void
    {
        $admin = $this->admin();
        $category = Category::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin.products.create').'?lang=bn')
            ->assertOk()
            ->assertSee('বাংলা (ঐচ্ছিক) / Bangla (optional)')
            ->assertSee('বাংলায় পণ্যের নাম')
            ->assertSee('name="short_description_bn"', false)
            ->assertSee('name="description_bn"', false)
            ->assertSee('বিক্রয় মূল্য')
            ->assertSee('ছাড় দেখতে দাম লিখুন।')
            ->assertDontSee('Selling price')
            ->assertDontSee('Create product');

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.products.store'), [
                'name' => 'Cotton Panjabi',
                'name_bn' => 'সুতির পাঞ্জাবি',
                'short_description_bn' => 'নরম সুতির কাপড়।',
                'description_bn' => 'ঈদের জন্য আরামদায়ক পাঞ্জাবি।',
                'category_id' => $category->id,
                'regular_price' => '1000',
                'selling_price' => '800',
                'track_stock' => '1',
                'stock_quantity' => '5',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.index'))
            ->assertSessionHas('message', '"Cotton Panjabi" পণ্য তৈরি হয়েছে।');

        $product = Product::query()->where('name', 'Cotton Panjabi')->firstOrFail();
        $this->assertSame('সুতির পাঞ্জাবি', $product->name_bn);
        $this->assertSame('নরম সুতির কাপড়।', $product->short_description_bn);
        $this->assertSame('ঈদের জন্য আরামদায়ক পাঞ্জাবি।', $product->description_bn);

        $this->actingAs($admin, 'admin')->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('value="সুতির পাঞ্জাবি"', false)
            ->assertSee('value="1000.00"', false);

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->put(route('admin.products.update', $product), [
                'name' => 'Cotton Panjabi',
                'name_bn' => str_repeat('ক', 201),
                'category_id' => $category->id,
                'regular_price' => '1000',
                'selling_price' => '1200',
            ])
            ->assertSessionHasErrors([
                'name_bn',
                'selling_price' => 'বিক্রয় মূল্য নিয়মিত দামের চেয়ে বেশি হতে পারবে না।',
            ]);
    }

    public function test_inventory_pages_and_adjust_messages_are_bangla(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 19)->setTime(15, 30));
        $admin = $this->admin();
        $product = $this->product();

        $this->actingAs($admin, 'admin')->get(route('admin.inventory.index').'?lang=bn')
            ->assertOk()
            ->assertSee('স্টক কম')
            ->assertSee('স্টক হিসাব নেই')
            ->assertSee('অ্যাডজাস্ট')
            ->assertSee('>২৫</td>', false)
            ->assertSee('data-stock="25"', false)
            ->assertSee('পরিমাণে পরিবর্তন')
            ->assertDontSee('Quantity change');

        $this->actingAs($admin, 'admin')->post(route('admin.inventory.adjust', $product), [
            'quantity' => '-5', 'type' => 'adjustment', 'reason' => 'Damaged',
        ])->assertSessionHas('message', '"Pulse Watch"-এর স্টক এখন ২০।');

        $this->actingAs($admin, 'admin')->post(route('admin.inventory.adjust', $product), [
            'quantity' => '-50', 'type' => 'adjustment', 'reason' => 'Lost',
        ])->assertSessionHasErrors(['quantity' => '"Pulse Watch"-এর যথেষ্ট স্টক নেই: চাওয়া হয়েছে ৫০, আছে ২০।']);

        $this->actingAs($admin, 'admin')->get(route('admin.inventory.movements', $product))
            ->assertOk()
            ->assertSee('স্টকের ইতিহাস')
            ->assertSee('হাতে করা অ্যাডজাস্টমেন্ট')
            ->assertSee('১৯ ডিসেম্বর ২০২৬')
            ->assertSee('-৫')
            ->assertDontSee('Stock after');
    }

    public function test_enum_labels_follow_the_locale(): void
    {
        $this->assertSame('Low stock', StockAvailability::LowStock->label());
        $this->assertSame('Cancelled order restock', InventoryMovementType::CancelRestore->label());

        app()->setLocale('bn');
        $this->assertSame('স্টক কম', StockAvailability::LowStock->label());
        $this->assertSame('বাতিল অর্ডারের স্টক ফেরত', InventoryMovementType::CancelRestore->label());
        app()->setLocale('en');
    }

    public function test_api_follows_accept_language_and_search_matches_bangla_names(): void
    {
        $product = $this->product(['short_description' => 'Smart watch', 'short_description_bn' => 'স্মার্ট ঘড়ি']);

        $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('message', 'পণ্যের তথ্য লোড হয়েছে।')
            ->assertJsonPath('data.name', 'পালস ঘড়ি')
            ->assertJsonPath('data.name_bn', 'পালস ঘড়ি')
            ->assertJsonPath('data.short_description', 'স্মার্ট ঘড়ি')
            ->assertJsonPath('data.category.name', 'গ্যাজেট')
            ->assertJsonPath('data.availability.label', 'স্টকে আছে')
            ->assertJsonPath('data.selling_price', '1200.00');

        $this->withHeader('Accept-Language', 'en')->getJson('/api/v1/products/'.$product->id)
            ->assertOk()
            ->assertJsonPath('data.name', 'Pulse Watch')
            ->assertJsonPath('data.availability.label', 'In stock');

        $this->getJson('/api/v1/search?q='.urlencode('পালস'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $product->id);

        $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/products/does-not-exist')
            ->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_bangla_showcase_seeder_fills_only_empty_fields_and_is_idempotent(): void
    {
        $category = Category::factory()->create(['name' => 'Smart Gadgets', 'slug' => 'smart-gadgets']);
        $edited = Product::factory()->create(['category_id' => $category->id, 'slug' => 'pulse-fit-smartwatch-s2', 'name_bn' => 'অ্যাডমিনের নাম']);
        $empty = Product::factory()->create(['category_id' => $category->id, 'slug' => 'voltmax-20000mah-power-bank']);

        $this->seed(ShowcaseBanglaSeeder::class);

        $this->assertSame('স্মার্ট গ্যাজেট', $category->fresh()->name_bn);
        $this->assertSame('অ্যাডমিনের নাম', $edited->fresh()->name_bn);
        $this->assertNotNull($edited->fresh()->short_description_bn);
        $this->assertSame('VoltMax ২০০০০mAh পাওয়ার ব্যাংক', $empty->fresh()->name_bn);
        $this->assertStringContainsString('লোডশেডিং', (string) $empty->fresh()->description_bn);

        $seeder = app(ShowcaseBanglaSeeder::class);
        $seeder->run();
        $this->assertSame(0, $seeder->updated);
    }
}
