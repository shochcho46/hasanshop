<?php

namespace Modules\Setting\Tests\Feature\Api;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

/** SPEC P18 #20: the public settings endpoint never returns secrets. */
class PublicSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    private function set(string $group, string $key, mixed $value): void
    {
        app(SettingService::class)->set($group, $key, $value);
    }

    public function test_public_settings_expose_store_info_and_never_secrets(): void
    {
        $this->set('general', 'store_name', 'Hasan Shop');
        $this->set('payment', 'gateway', 'sslcommerz');
        $this->set('payment', 'sslcommerz_store_id', 'store-id-secret-123');
        $this->set('payment', 'sslcommerz_store_password', 'store-password-secret-456');
        $this->set('courier', 'steadfast_api_key', 'steadfast-api-key-789');
        $this->set('courier', 'steadfast_secret_key', 'steadfast-secret-key-000');
        $this->set('courier', 'webhook_token', 'webhook-token-abcdefghijkl');
        $this->set('notification', 'admin_notify_email', 'owner-private@example.test');
        $this->set('delivery', 'location_based_enabled', true);

        $response = $this->getJson('/api/v1/settings/public')->assertOk();

        $response->assertJsonPath('data.store.name', 'Hasan Shop')
            ->assertJsonPath('data.currency.code', 'BDT')
            ->assertJsonPath('data.delivery.default_fee', '80.00')
            ->assertJsonPath('data.delivery.zones.0.id', 'inside_dhaka')
            ->assertJsonPath('data.delivery.zones.1.fee', '130.00')
            ->assertJsonPath('data.payment_methods.available.0.id', 'cod')
            ->assertJsonPath('data.maintenance', false);

        // Online is enabled-but-off by default, so only COD is offered.
        $this->assertCount(1, $response->json('data.payment_methods.available'));

        $json = $response->getContent();
        foreach (['store-id-secret-123', 'store-password-secret-456', 'steadfast-api-key-789', 'steadfast-secret-key-000', 'webhook-token-abcdefghijkl', 'owner-private@example.test', 'sslcommerz_store', 'secret_key', 'api_key'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
    }

    public function test_settings_stay_reachable_during_maintenance_while_shopping_is_closed(): void
    {
        $this->set('general', 'site_status', 'maintenance');

        $this->getJson('/api/v1/settings/public')->assertOk()->assertJsonPath('data.maintenance', true);
        $this->getJson('/api/v1/products')->assertStatus(503)->assertJsonPath('success', false);
    }
}
