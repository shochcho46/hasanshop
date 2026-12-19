<?php

namespace Tests\Feature\I18n;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Modules\Setting\Database\Seeders\SettingsSeeder;

class DefaultLocaleSettingTest extends I18nTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'store_name' => 'HasanShop',
            'currency_symbol' => '৳',
            'timezone' => 'Asia/Dhaka',
            'site_status' => 'live',
        ], $overrides);
    }

    public function test_admin_can_set_the_default_language(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(SettingsSeeder::class);
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['settings.view', 'settings.edit']);

        $this->assertSame('en', setting('general.default_locale'));

        $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.edit', 'general'))
            ->assertOk()
            ->assertSee('name="default_locale"', false);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $this->payload(['default_locale' => 'fr']))
            ->assertSessionHasErrors('default_locale');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $this->payload(['default_locale' => 'bn']))
            ->assertSessionHasNoErrors();
        $this->assertSame('bn', setting('general.default_locale'));

        // A save that omits the field keeps the saved value.
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $this->payload())
            ->assertSessionHasNoErrors();
        $this->assertSame('bn', setting('general.default_locale'));
    }
}
