<?php

namespace Modules\Courier\Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Tests\TestCase;

class CourierAccountTest extends TestCase
{
    use CourierTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function manager()
    {
        return $this->courierAdmin(['courier.view', 'settings.edit']);
    }

    public function test_an_admin_adds_an_account_with_encrypted_secrets_and_sees_the_token_once(): void
    {
        $this->actingAs($this->manager(), 'admin')
            ->post(route('admin.courier.accounts.store'), [
                'driver' => 'steadfast',
                'name' => 'Steadfast Shop',
                'api_key' => 'my-api-key-123456',
                'secret_key' => 'my-secret-key-654321',
                'is_active' => 1,
                'pickup_address' => 'Mirpur 10, Dhaka',
            ])
            ->assertRedirect(route('admin.courier.accounts.index'))
            ->assertSessionHas('courier_new_token');

        $account = CourierAccount::sole();
        $this->assertTrue($account->is_default); // the first account becomes the default
        $this->assertSame('my-api-key-123456', $account->credential('api_key'));
        $this->assertSame('Mirpur 10, Dhaka', $account->setting('pickup_address'));
        $this->assertSame(40, strlen((string) $account->webhook_token));

        // Stored encrypted, never in plain text.
        $raw = DB::table('courier_accounts')->first();
        $this->assertStringNotContainsString('my-api-key-123456', (string) $raw->credentials);
        $this->assertStringNotContainsString((string) $account->webhook_token, (string) $raw->webhook_token);

        // The webhook token is shown once, right after saving (to paste into Steadfast) ...
        $admin = $this->manager();
        $this->actingAs($admin, 'admin')->get(route('admin.courier.accounts.index'))
            ->assertOk()->assertSee($account->webhook_token);
        // ... and never again; API keys are never rendered.
        $this->actingAs($admin, 'admin')->get(route('admin.courier.accounts.index'))
            ->assertOk()->assertSee('Steadfast Shop')->assertDontSee('my-api-key-123456')->assertDontSee($account->webhook_token)
            ->assertSee(route('webhooks.steadfast'));
        $this->actingAs($this->manager(), 'admin')->get(route('admin.courier.accounts.edit', $account))
            ->assertOk()->assertDontSee('my-api-key-123456')->assertDontSee('my-secret-key-654321');
    }

    public function test_keys_are_required_when_adding(): void
    {
        $this->actingAs($this->manager(), 'admin')
            ->post(route('admin.courier.accounts.store'), ['driver' => 'steadfast', 'name' => 'X'])
            ->assertSessionHasErrors(['api_key', 'secret_key']);

        $this->actingAs($this->manager(), 'admin')
            ->post(route('admin.courier.accounts.store'), ['driver' => 'pathao', 'name' => 'X', 'api_key' => 'a', 'secret_key' => 'b'])
            ->assertSessionHasErrors('driver');
    }

    public function test_an_empty_secret_keeps_the_saved_value(): void
    {
        $account = $this->steadfastAccount();
        $token = $account->webhook_token;

        $this->actingAs($this->manager(), 'admin')
            ->put(route('admin.courier.accounts.update', $account), ['name' => 'Renamed', 'api_key' => '', 'secret_key' => 'new-secret-xyz', 'is_active' => 1])
            ->assertRedirect();

        $account->refresh();
        $this->assertSame('Renamed', $account->name);
        $this->assertSame('acct-api-key-AAAA-1111', $account->credential('api_key'));
        $this->assertSame('new-secret-xyz', $account->credential('secret_key'));
        $this->assertSame($token, $account->webhook_token);
    }

    public function test_switching_the_default_and_regenerating_the_token(): void
    {
        $first = $this->steadfastAccount();
        $second = $this->steadfastAccount(['name' => 'Second', 'is_default' => false, 'webhook_token' => 'second-token-DDDDDDDDDDDD']);

        $this->actingAs($this->manager(), 'admin')->post(route('admin.courier.accounts.default', $second))->assertRedirect();
        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertSame($second->id, app(CourierManager::class)->defaultAccount()?->id);

        $this->actingAs($this->manager(), 'admin')->post(route('admin.courier.accounts.token', $second))
            ->assertSessionHas('courier_new_token');
        $this->assertNotSame('second-token-DDDDDDDDDDDD', $second->fresh()->webhook_token);
    }

    public function test_delete_is_refused_while_parcels_are_on_the_road(): void
    {
        $account = $this->steadfastAccount();
        $shipment = CourierShipment::factory()->booked('in_review')->create(['courier_account_id' => $account->id]);

        $this->actingAs($this->manager(), 'admin')->delete(route('admin.courier.accounts.destroy', $account))
            ->assertSessionHas('alert-type', 'error');
        $this->assertModelExists($account);

        $shipment->forceFill(['courier_status' => 'delivered'])->save();
        $this->actingAs($this->manager(), 'admin')->delete(route('admin.courier.accounts.destroy', $account))
            ->assertRedirect(route('admin.courier.accounts.index'));
        $this->assertModelMissing($account);
        $this->assertNull($shipment->fresh()->courier_account_id);
    }

    public function test_import_from_settings_creates_the_account_once(): void
    {
        $this->configureSteadfast();

        $this->actingAs($this->manager(), 'admin')->get(route('admin.courier.accounts.index'))
            ->assertOk()->assertSee('Import from Settings');

        $this->actingAs($this->manager(), 'admin')->post(route('admin.courier.accounts.import'))->assertRedirect();
        $this->actingAs($this->manager(), 'admin')->post(route('admin.courier.accounts.import'))->assertRedirect();

        $account = CourierAccount::sole();
        $this->assertSame(self::API_KEY, $account->credential('api_key'));
        $this->assertSame(self::WEBHOOK_TOKEN, $account->webhook_token);
        $this->assertTrue($account->is_default);
    }

    public function test_test_connection_reports_the_balance(): void
    {
        $account = $this->steadfastAccount();
        Http::fake([
            self::BASE.'/ping' => Http::response(['status' => 200, 'message' => 'pong']),
            self::BASE.'/get_balance' => Http::response(['status' => 200, 'current_balance' => 1250]),
        ]);

        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')->post(route('admin.courier.accounts.test', $account))
            ->assertSessionHas('alert-type', 'success');

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/get_balance') && $r->hasHeader('Api-Key', 'acct-api-key-AAAA-1111'));
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/ping') && ! $r->hasHeader('Api-Key'));
    }

    public function test_managing_accounts_needs_settings_edit(): void
    {
        $account = $this->steadfastAccount();
        $viewer = $this->courierAdmin(['courier.view']);

        $this->actingAs($viewer, 'admin')->get(route('admin.courier.accounts.index'))->assertOk()->assertDontSee(route('admin.courier.accounts.create'));
        $this->actingAs($viewer, 'admin')->get(route('admin.courier.accounts.create'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->put(route('admin.courier.accounts.update', $account), ['name' => 'X'])->assertForbidden();
        $this->actingAs($viewer, 'admin')->delete(route('admin.courier.accounts.destroy', $account))->assertForbidden();
        $this->actingAs($this->courierAdmin([]), 'admin')->get(route('admin.courier.accounts.index'))->assertForbidden();
    }
}
