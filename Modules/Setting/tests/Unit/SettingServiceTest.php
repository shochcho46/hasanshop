<?php

namespace Modules\Setting\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class SettingServiceTest extends TestCase
{
    use RefreshDatabase;

    private SettingService $settings;

    protected function setUp(): void
    {
        parent::setUp();
        $this->settings = app(SettingService::class);
    }

    public function test_service_is_a_shared_instance(): void
    {
        $this->assertSame(app(SettingService::class), app(SettingService::class));
    }

    public function test_casts_bool_int_and_decimal(): void
    {
        $this->settings->set('checkout', 'cod_enabled', false);
        $this->settings->set('inventory', 'low_stock_threshold', '12');
        $this->settings->set('delivery', 'default_fee', '95.5');

        $this->assertFalse($this->settings->get('checkout.cod_enabled'));
        $this->assertSame(12, $this->settings->get('inventory.low_stock_threshold'));
        $this->assertSame('95.50', $this->settings->get('delivery.default_fee'));

        $this->settings->set('checkout', 'cod_enabled', '1');
        $this->assertTrue($this->settings->get('checkout.cod_enabled'));

        $this->assertDatabaseHas('settings', ['group' => 'delivery', 'key' => 'default_fee', 'value' => '95.50', 'type' => 'decimal']);
    }

    public function test_json_and_explicit_types_for_unknown_keys(): void
    {
        $this->settings->set('general', 'home_sections', ['hero', 'categories'], 'json');
        $this->settings->set('general', 'custom_flag', true, 'bool');

        $this->assertSame(['hero', 'categories'], $this->settings->get('general.home_sections'));
        $this->assertTrue($this->settings->get('general.custom_flag'));
    }

    public function test_decimal_rejects_floats_and_malformed_values(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->settings->set('delivery', 'default_fee', 80.5);
    }

    public function test_secrets_are_encrypted_at_rest(): void
    {
        $this->settings->set('courier', 'steadfast_api_key', 'live-api-key-123');

        $raw = DB::table('settings')->where('group', 'courier')->where('key', 'steadfast_api_key')->first();

        $this->assertNotSame('live-api-key-123', $raw->value);
        $this->assertStringNotContainsString('live-api-key-123', $raw->value);
        $this->assertSame(1, (int) $raw->is_encrypted);
        $this->assertSame('secret', $raw->type);
        $this->assertSame('live-api-key-123', Crypt::decryptString($raw->value));
        $this->assertSame('live-api-key-123', $this->settings->get('courier.steadfast_api_key'));

        // The shared cache holds the encrypted value only.
        $this->assertStringNotContainsString('live-api-key-123', serialize(Cache::get(SettingService::CACHE_KEY)));
    }

    public function test_cache_is_busted_on_set(): void
    {
        $this->settings->set('delivery', 'default_fee', '80');
        $this->assertSame('80.00', $this->settings->get('delivery.default_fee'));
        $this->assertTrue(Cache::has(SettingService::CACHE_KEY));

        $this->settings->set('delivery', 'default_fee', '120');

        $this->assertSame('120.00', $this->settings->get('delivery.default_fee'));
        $this->assertSame('120.00', app(SettingService::class)->get('delivery.default_fee'));
        $this->assertSame('120.00', setting('delivery.default_fee'));
    }

    public function test_cached_values_are_served_without_querying(): void
    {
        $this->settings->set('general', 'store_name', 'Cached Shop');
        $this->settings->get('general.store_name');

        // A fresh instance (next request) reads the shared cache, not the table.
        $fresh = new SettingService;
        DB::enableQueryLog();
        $this->assertSame('Cached Shop', $fresh->get('general.store_name'));
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_defaults_when_missing(): void
    {
        $this->assertSame(80, setting('delivery.unknown_fee', 80));
        $this->assertSame('80.00', setting('delivery.default_fee'));
        $this->assertSame('Asia/Dhaka', setting('general.timezone'));
        $this->assertSame('৳', setting('general.currency_symbol'));
    }

    public function test_group_set_many_and_forget(): void
    {
        $this->settings->setMany('delivery', ['default_fee' => '60', 'location_based_enabled' => true]);

        $group = $this->settings->group('delivery');
        $this->assertSame('60.00', $group['default_fee']);
        $this->assertTrue($group['location_based_enabled']);
        $this->assertSame('130.00', $group['outside_dhaka_fee']); // schema default

        $this->settings->forget('delivery.default_fee');
        $this->assertSame('80.00', $this->settings->get('delivery.default_fee'));
        $this->assertDatabaseMissing('settings', ['group' => 'delivery', 'key' => 'default_fee']);
    }

    public function test_invalid_keys_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->settings->get('no_group_separator');
    }

    public function test_money_helper_uses_currency_setting(): void
    {
        $this->settings->set('general', 'currency_symbol', 'Tk ');
        $this->assertSame('Tk 1,200', money('1200.00'));
    }
}
