<?php

namespace Modules\Setting\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Modules\Setting\Services\SettingService;
use Modules\Setting\Support\SettingSchema;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: admin settings pages, the saved flash, validation and the maintenance page. */
class BanglaSettingsTest extends I18nTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function admin(array $permissions = ['settings.view', 'settings.edit']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    public function test_settings_pages_render_in_bangla(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get(route('admin.settings.edit', 'general').'?lang=bn')
            ->assertOk()
            ->assertSee('সাধারণ সেটিংস')
            ->assertSee('দোকানের নাম')
            ->assertSee('ডিফল্ট ভাষা')
            ->assertSee('সাধারণ সেটিংস সংরক্ষণ করুন')
            ->assertSee('মেইনটেন্যান্স')
            ->assertDontSee('Store name')
            ->assertDontSee('Save general settings');

        $this->actingAs($admin, 'admin')->get(route('admin.settings.edit', 'delivery'))
            ->assertOk()
            ->assertSee('ঢাকার ভেতরে চার্জ')
            ->assertSee('ফ্রি ডেলিভারির ন্যূনতম অর্ডার')
            ->assertDontSee('Inside Dhaka fee');

        $this->actingAs($admin, 'admin')->get(route('admin.settings.edit', 'payment'))
            ->assertOk()
            ->assertSee('কোনোটি নয়')
            ->assertSee('স্যান্ডবক্স (টেস্ট) মোড')
            ->assertSee('সেট করা নেই');
    }

    public function test_read_only_notice_is_bangla(): void
    {
        $this->actingAs($this->admin(['settings.view']), 'admin')
            ->get(route('admin.settings.edit', 'checkout').'?lang=bn')
            ->assertOk()
            ->assertSee('আপনি এই সেটিংস দেখতে পারবেন, কিন্তু বদলাতে পারবেন না।')
            ->assertSee('ক্যাশ অন ডেলিভারি');
    }

    public function test_saved_flash_and_validation_are_bangla(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->put(route('admin.settings.update', 'checkout'), [
                'guest_checkout_enabled' => '1',
                'registration_enabled' => '1',
                'cod_enabled' => '0',
                'online_payment_enabled' => '0',
            ])
            ->assertSessionHasErrors(['cod_enabled' => 'অন্তত একটি পেমেন্ট পদ্ধতি চালু রাখুন।']);

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->put(route('admin.settings.update', 'inventory'), [
                'enabled' => '1',
                'low_stock_threshold' => '7',
                'reservation_policy' => 'deduct_on_order',
            ])
            ->assertSessionHas('message', 'স্টক সেটিংস সংরক্ষণ করা হয়েছে।');
    }

    public function test_english_stays_the_default(): void
    {
        $this->assertSame('General', SettingSchema::groupMeta('general')['label']);
        $this->assertSame('Store name', SettingSchema::field('general', 'store_name')['label']);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.settings.edit', 'general'))
            ->assertOk()
            ->assertSee('Save general settings')
            ->assertDontSee('দোকানের নাম');
    }

    public function test_maintenance_page_and_json_are_bangla(): void
    {
        app(SettingService::class)->set('general', 'site_status', 'maintenance');

        $this->get('/?lang=bn')
            ->assertStatus(503)
            ->assertSee('নির্ধারিত রক্ষণাবেক্ষণের কাজ চলছে।')
            ->assertDontSee('scheduled maintenance');

        $this->withHeader('Accept-Language', 'bn')->getJson('/api/v1/products')
            ->assertStatus(503)
            ->assertJsonPath('message', 'নির্ধারিত রক্ষণাবেক্ষণের কাজ চলছে। কিছুক্ষণ পর আবার চেষ্টা করুন।');
    }
}
