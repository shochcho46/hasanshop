<?php

namespace Modules\Setting\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Setting\Database\Seeders\SettingsSeeder;
use Modules\Setting\Models\Setting;
use Modules\Setting\Providers\SettingServiceProvider;
use Modules\Setting\Services\SettingService;
use Modules\Setting\Support\SettingSchema;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingsSeeder::class);
    }

    private function editor(): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['settings.view', 'settings.edit']);

        return $admin;
    }

    private function deliveryPayload(array $overrides = []): array
    {
        return array_merge([
            'default_fee' => '90',
            'location_based_enabled' => '1',
            'inside_dhaka_fee' => '60.50',
            'outside_dhaka_fee' => '150',
            'free_delivery_threshold' => '3000',
            'instructions' => 'Delivery within 3 days.',
        ], $overrides);
    }

    public function test_seeder_stores_defaults_and_is_idempotent(): void
    {
        $count = collect(SettingSchema::all())->sum(fn ($fields) => count($fields));
        $this->assertSame($count, DB::table('settings')->count());

        app(SettingService::class)->set('delivery', 'default_fee', '99');
        $this->seed(SettingsSeeder::class);

        $this->assertSame($count, DB::table('settings')->count());
        $this->assertSame('99.00', setting('delivery.default_fee'));
        $this->assertTrue(setting('checkout.cod_enabled'));
        $this->assertFalse(setting('checkout.online_payment_enabled'));
        $this->assertTrue(setting('checkout.guest_checkout_enabled'));
        $this->assertSame('70.00', setting('delivery.inside_dhaka_fee'));
        $this->assertSame('130.00', setting('delivery.outside_dhaka_fee'));
        $this->assertFalse(setting('delivery.location_based_enabled'));
        $this->assertNull(setting('delivery.free_delivery_threshold'));
        $this->assertTrue(setting('inventory.enabled'));
        $this->assertSame(5, setting('inventory.low_stock_threshold'));
    }

    public function test_admin_with_settings_edit_updates_delivery_settings(): void
    {
        $this->actingAs($this->editor(), 'admin')
            ->put(route('admin.settings.update', 'delivery'), $this->deliveryPayload())
            ->assertRedirect(route('admin.settings.edit', 'delivery'))
            ->assertSessionHas('alert-type', 'success');

        $this->assertSame('90.00', setting('delivery.default_fee'));
        $this->assertTrue(setting('delivery.location_based_enabled'));
        $this->assertSame('60.50', setting('delivery.inside_dhaka_fee'));
        $this->assertSame('150.00', setting('delivery.outside_dhaka_fee'));
        $this->assertSame('3000.00', setting('delivery.free_delivery_threshold'));
        $this->assertSame('Delivery within 3 days.', setting('delivery.instructions'));
    }

    public function test_unchecked_switch_saves_false_and_empty_threshold_saves_null(): void
    {
        $this->actingAs($this->editor(), 'admin')
            ->put(route('admin.settings.update', 'delivery'), $this->deliveryPayload([
                'location_based_enabled' => '0',
                'free_delivery_threshold' => '',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertFalse(setting('delivery.location_based_enabled'));
        $this->assertNull(setting('delivery.free_delivery_threshold'));
    }

    public function test_every_group_page_renders_for_viewer(): void
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo('settings.view');

        foreach (SettingSchema::groups() as $group) {
            $this->actingAs($admin, 'admin')
                ->get(route('admin.settings.edit', $group))
                ->assertOk()
                ->assertSee(SettingSchema::groupMeta($group)['label'].' settings')
                ->assertSee('You can view these settings but not change them.');
        }

        $this->actingAs($admin, 'admin')->get(route('admin.settings.index'))
            ->assertRedirect(route('admin.settings.edit', 'general'));
    }

    public function test_unknown_group_is_not_found(): void
    {
        $this->actingAs($this->editor(), 'admin')->get('admin/settings/secrets')->assertNotFound();
    }

    public function test_admin_without_settings_edit_gets_403(): void
    {
        $viewer = Admin::factory()->create();
        $viewer->givePermissionTo('settings.view');

        $this->actingAs($viewer, 'admin')
            ->put(route('admin.settings.update', 'delivery'), $this->deliveryPayload())
            ->assertForbidden();

        $nobody = Admin::factory()->create();
        $this->actingAs($nobody, 'admin')->get(route('admin.settings.edit', 'delivery'))->assertForbidden();

        $this->assertSame('80.00', setting('delivery.default_fee'));
    }

    public function test_manager_role_can_view_but_not_edit(): void
    {
        $manager = Admin::factory()->create();
        $manager->assignRole('Manager');

        $this->actingAs($manager, 'admin')->get(route('admin.settings.edit', 'general'))->assertOk();
        $this->actingAs($manager, 'admin')
            ->put(route('admin.settings.update', 'delivery'), $this->deliveryPayload())
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get(route('admin.settings.edit', 'general'))->assertRedirect(route('adminLogin'));
        $this->put(route('admin.settings.update', 'delivery'), $this->deliveryPayload())->assertRedirect(route('adminLogin'));
        $this->assertSame('80.00', setting('delivery.default_fee'));
    }

    public function test_secret_is_never_rendered_and_empty_submission_keeps_old_value(): void
    {
        $admin = $this->editor();
        app(SettingService::class)->set('payment', 'sslcommerz_store_id', 'store-id-SECRET-1');
        app(SettingService::class)->set('payment', 'sslcommerz_store_password', 'store-pass-SECRET-2');

        $this->actingAs($admin, 'admin')->get(route('admin.settings.edit', 'payment'))
            ->assertOk()
            ->assertDontSee('store-id-SECRET-1')
            ->assertDontSee('store-pass-SECRET-2')
            ->assertSee('•••• saved');

        $payload = [
            'gateway' => 'sslcommerz',
            'sslcommerz_store_id' => '',
            'sslcommerz_store_password' => 'new-store-pass',
            'sandbox' => '1',
        ];

        $this->actingAs($admin, 'admin')->put(route('admin.settings.update', 'payment'), $payload)->assertSessionHasNoErrors();

        $this->assertSame('store-id-SECRET-1', setting('payment.sslcommerz_store_id'));
        $this->assertSame('new-store-pass', setting('payment.sslcommerz_store_password'));
        $this->assertSame('sslcommerz', setting('payment.gateway'));

        // The "Clear" checkbox removes a secret.
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'payment'), $payload + ['clear' => ['sslcommerz_store_id' => '1']])
            ->assertSessionHasNoErrors();

        $this->assertNull(setting('payment.sslcommerz_store_id'));
        $this->assertFalse(app(SettingService::class)->has('payment.sslcommerz_store_id'));
        $this->assertSame('new-store-pass', setting('payment.sslcommerz_store_password'));
    }

    public function test_courier_tab_is_removed_but_saved_courier_keys_are_kept(): void
    {
        $admin = $this->editor();
        app(SettingService::class)->set('courier', 'steadfast_api_key', 'sf-key-SECRET-1');

        // Courier keys are managed under Admin → Courier → Courier accounts now.
        $this->assertNotContains('courier', SettingSchema::groups());
        $this->actingAs($admin, 'admin')->get('/admin/settings/courier')->assertNotFound();
        $this->actingAs($admin, 'admin')->put('/admin/settings/courier', ['steadfast_api_key' => 'x'])->assertNotFound();

        $this->actingAs($admin, 'admin')->get(route('admin.settings.edit', 'general'))
            ->assertOk()
            ->assertDontSee('/admin/settings/courier', false);

        // Stored values stay readable (encrypted) for the legacy fallback and "Import from Settings".
        $this->assertSame('sf-key-SECRET-1', setting('courier.steadfast_api_key'));
        $this->assertSame('https://portal.packzy.com/api/v1', setting('courier.steadfast_base_url'));
    }

    public function test_invalid_data_returns_validation_errors(): void
    {
        $admin = $this->editor();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.settings.edit', 'delivery'))
            ->put(route('admin.settings.update', 'delivery'), $this->deliveryPayload([
                'default_fee' => '-5',
                'inside_dhaka_fee' => 'abc',
                'outside_dhaka_fee' => '200000',
                'free_delivery_threshold' => '10.999',
            ]))
            ->assertRedirect(route('admin.settings.edit', 'delivery'))
            ->assertSessionHasErrors(['default_fee', 'inside_dhaka_fee', 'outside_dhaka_fee', 'free_delivery_threshold']);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), [
                'store_name' => '',
                'email' => 'not-an-email',
                'facebook' => 'javascript:alert(1)',
                'timezone' => 'Mars/Olympus',
                'site_status' => 'closed',
                'currency_symbol' => '৳',
                'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors(['store_name', 'email', 'facebook', 'timezone', 'site_status', 'logo']);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'checkout'), [
                'guest_checkout_enabled' => '1', 'registration_enabled' => '1',
                'cod_enabled' => '0', 'online_payment_enabled' => '0',
            ])
            ->assertSessionHasErrors(['cod_enabled']);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'notification'), [
                'order_confirmation_sms' => '0', 'order_status_sms' => '0',
                'admin_new_order_email' => '1', 'admin_notify_email' => '',
            ])
            ->assertSessionHasErrors(['admin_notify_email']);

        $this->assertSame('80.00', setting('delivery.default_fee'));
        $this->assertSame('HasanShop', setting('general.store_name'));
        $this->assertTrue(setting('checkout.cod_enabled'));
    }

    public function test_general_settings_store_logo_with_media_library_and_replace_it(): void
    {
        config(['media-library.disk_name' => 's3']);
        Storage::fake('s3', ['url' => 'https://assets.test']);
        Storage::fake('public');
        $admin = $this->editor();
        $legacyPath = 'settings/legacy-logo.png';
        Storage::disk('public')->put($legacyPath, 'legacy image');
        app(SettingService::class)->set('general', 'logo', $legacyPath);
        $this->assertTrue(app(SettingService::class)->has('general.logo'));

        $payload = [
            'store_name' => 'Hasan Shop BD',
            'phone' => '01712345678',
            'email' => 'hello@hasanshop.test',
            'currency_symbol' => '৳',
            'timezone' => 'Asia/Dhaka',
            'site_status' => 'live',
            'facebook' => 'https://facebook.com/hasanshop',
            'hero_title' => 'Fresh drops',
        ];

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $payload + ['logo' => UploadedFile::fake()->image('logo.png', 200, 80)])
            ->assertSessionHasNoErrors();

        $setting = Setting::query()->where('group', 'general')->where('key', 'logo')->firstOrFail();
        $firstMedia = $setting->getFirstMedia($setting->fileCollectionName());
        $this->assertNotNull($firstMedia);
        $this->assertSame('s3', $firstMedia->disk);
        $firstPath = $firstMedia->getPathRelativeToRoot();
        Storage::disk('s3')->assertExists($firstPath);
        Storage::disk('public')->assertMissing($legacyPath);
        $this->assertNull(setting('general.logo'));
        $this->assertTrue(app(SettingService::class)->has('general.logo'));
        $this->assertSame('Hasan Shop BD', setting('general.store_name'));

        // A save without an upload keeps the logo.
        $this->actingAs($admin, 'admin')->put(route('admin.settings.update', 'general'), $payload)->assertSessionHasNoErrors();
        $this->assertSame($firstMedia->id, $setting->fresh()->getFirstMedia($setting->fileCollectionName())?->id);

        // A new upload replaces the media and deletes its previous S3 file.
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $payload + ['logo' => UploadedFile::fake()->image('logo2.webp', 200, 80)])
            ->assertSessionHasNoErrors();
        $secondMedia = $setting->fresh()->getFirstMedia($setting->fileCollectionName());
        $this->assertNotNull($secondMedia);
        $this->assertNotSame($firstMedia->id, $secondMedia->id);
        Storage::disk('s3')->assertMissing($firstPath);
        Storage::disk('s3')->assertExists($secondMedia->getPathRelativeToRoot());

        // Remove clears it.
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $payload + ['clear' => ['logo' => '1']])
            ->assertSessionHasNoErrors();
        $this->assertNull(setting('general.logo'));
        $this->assertNull($setting->fresh()->getFirstMedia($setting->fileCollectionName()));
        $this->assertFalse(app(SettingService::class)->has('general.logo'));
        Storage::disk('s3')->assertMissing($secondMedia->getPathRelativeToRoot());
    }

    public function test_uploaded_logo_is_served_without_the_storage_symlink(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('settings/logo-abc.png', 'PNGDATA');
        Storage::disk('public')->put('private/other.txt', 'nope');
        app(SettingService::class)->set('general', 'logo', 'settings/logo-abc.png');

        $url = app(SettingService::class)->fileUrl('general.logo');
        $this->assertSame(route('settings.file', ['path' => 'settings/logo-abc.png']), $url);
        $this->assertStringNotContainsString('/storage/', $url);

        $response = $this->get($url)->assertOk();
        $this->assertStringContainsString('immutable', $response->headers->get('Cache-Control'));

        // Only files under settings/ are served; traversal and missing files are 404.
        $this->get('/setting-files/private/other.txt')->assertNotFound();
        $this->get('/setting-files/settings/../private/other.txt')->assertNotFound();
        $this->get('/setting-files/settings/missing.png')->assertNotFound();
    }

    public function test_latest_uploaded_logo_and_favicon_are_used_in_admin_and_storefront_views(): void
    {
        config(['media-library.disk_name' => 's3']);
        Storage::fake('s3', ['url' => 'https://assets.test']);
        $admin = $this->editor();
        $payload = [
            'store_name' => 'Hasan Shop BD',
            'phone' => '01712345678',
            'email' => 'hello@hasanshop.test',
            'currency_symbol' => '৳',
            'timezone' => 'Asia/Dhaka',
            'site_status' => 'live',
            'facebook' => '',
            'hero_title' => '',
        ];

        $saveAssets = function (string $logoName, string $faviconName) use ($admin, $payload): void {
            $this->actingAs($admin, 'admin')
                ->put(route('admin.settings.update', 'general'), $payload + [
                    'logo' => UploadedFile::fake()->image($logoName, 200, 80),
                    'favicon' => UploadedFile::fake()->image($faviconName, 32, 32),
                ])
                ->assertSessionHasNoErrors();
        };

        $saveAssets('logo-first.png', 'favicon-first.png');
        $firstLogoUrl = app(SettingService::class)->fileUrl('general.logo');
        $firstFaviconUrl = app(SettingService::class)->fileUrl('general.favicon');

        $saveAssets('logo-latest.png', 'favicon-latest.png');
        $latestLogoUrl = app(SettingService::class)->fileUrl('general.logo');
        $latestFaviconUrl = app(SettingService::class)->fileUrl('general.favicon');

        $this->assertNotSame($firstLogoUrl, $latestLogoUrl);
        $this->assertNotSame($firstFaviconUrl, $latestFaviconUrl);
        $this->assertStringStartsWith('https://assets.test/', $latestLogoUrl);
        $this->assertStringStartsWith('https://assets.test/', $latestFaviconUrl);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee($latestLogoUrl, false)
            ->assertSee($latestFaviconUrl, false)
            ->assertDontSee($firstLogoUrl, false)
            ->assertDontSee($firstFaviconUrl, false);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit', 'general'))
            ->assertOk()
            ->assertSee($latestLogoUrl, false)
            ->assertSee($latestFaviconUrl, false)
            ->assertDontSee($firstLogoUrl, false)
            ->assertDontSee($firstFaviconUrl, false);

        $this->get(route('adminLogin'))
            ->assertOk()
            ->assertSee($latestLogoUrl, false)
            ->assertSee($latestFaviconUrl, false);
        $this->get(route('login'))
            ->assertOk()
            ->assertSee($latestFaviconUrl, false);
    }

    public function test_public_settings_contain_no_secrets(): void
    {
        $service = app(SettingService::class);
        $service->set('payment', 'sslcommerz_store_id', 'store-id-SECRET');
        $service->set('payment', 'sslcommerz_store_password', 'store-pass-SECRET');
        $service->set('courier', 'steadfast_api_key', 'api-SECRET');
        $service->set('courier', 'steadfast_secret_key', 'secret-SECRET');
        $service->set('courier', 'webhook_token', 'token-SECRET-123456');

        $public = $service->publicSettings();
        $json = json_encode($public);

        $this->assertStringNotContainsString('SECRET', $json);
        foreach (['sslcommerz_store_id', 'sslcommerz_store_password', 'steadfast_api_key', 'steadfast_secret_key', 'webhook_token'] as $key) {
            $this->assertStringNotContainsString($key, $json);
        }

        $this->assertSame('HasanShop', $public['store']['name']);
        $this->assertSame('৳', $public['currency']['symbol']);
        $this->assertTrue($public['payment_methods']['cod_enabled']);
        $this->assertFalse($public['payment_methods']['online_payment_enabled']);
        $this->assertSame('80.00', $public['delivery']['default_fee']);
        $this->assertArrayHasKey('hero', $public);
        $this->assertArrayHasKey('social', $public);
    }

    public function test_sidebar_shows_settings_link_only_with_permission(): void
    {
        $link = 'href="'.route('admin.settings.edit', 'general').'" class="nav-link';

        // Phase 11: the dashboard itself needs dashboard.view.
        $nobody = Admin::factory()->create();
        $nobody->givePermissionTo('dashboard.view');
        $this->actingAs($nobody, 'admin')->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee($link, false);

        $viewer = Admin::factory()->create();
        $viewer->givePermissionTo(['settings.view', 'dashboard.view']);
        $this->actingAs($viewer, 'admin')->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($link, false);
    }

    public function test_timezone_setting_is_applied_at_boot(): void
    {
        $original = date_default_timezone_get();
        app(SettingService::class)->set('general', 'timezone', 'Europe/London');

        try {
            (new SettingServiceProvider(app()))->applyTimezone();

            $this->assertSame('Europe/London', config('app.timezone'));
            $this->assertSame('Europe/London', date_default_timezone_get());
        } finally {
            date_default_timezone_set($original);
        }
    }
}
