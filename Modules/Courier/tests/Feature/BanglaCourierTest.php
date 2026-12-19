<?php

namespace Modules\Courier\Tests\Feature;

use App\ApiResponseTrait;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Support\CourierStatus;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Tests\Feature\I18n\I18nTestCase;

/** Courier admin pages, the order panel, flash messages and the courier block of the tracking API in Bangla. */
class BanglaCourierTest extends I18nTestCase
{
    use CourierTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_shipments_page_in_bangla(): void
    {
        $this->configureSteadfast();
        $booked = CourierShipment::factory()->booked('hold')->create(['attempts' => 2]);
        CourierShipment::factory()->create();

        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')
            ->get(route('admin.courier.index', ['lang' => 'bn']))
            ->assertOk()
            ->assertSee('কুরিয়ার শিপমেন্ট')
            ->assertSee('হোল্ডে আছে')
            ->assertSee('বুক হয়েছে')
            ->assertSee('ব্যর্থ')
            ->assertSee('৳১,০৮০')
            ->assertSee($booked->invoice)          // order numbers stay in English digits
            ->assertSee($booked->tracking_code)
            ->assertDontSee('Courier shipments')
            ->assertDontSee('On hold')
            ->assertDontSee('Last sync');
    }

    public function test_not_configured_warning_in_bangla(): void
    {
        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.courier.index'))
            ->assertOk()
            ->assertSee('কুরিয়ার অ্যাকাউন্টে Steadfast সেটআপ করুন')
            ->assertDontSee('Set up Steadfast in Courier accounts');
    }

    public function test_order_panel_in_bangla(): void
    {
        $this->configureSteadfast();
        $order = $this->confirmedOrder();
        Auth::shouldUse('admin');
        $this->actingAs($this->courierAdmin(['courier.view', 'courier.book', 'courier.sync', 'settings.view']), 'admin');
        app()->setLocale('bn');

        $html = view('courier::admin.partials.order-panel', ['order' => $order->fresh()])->render();

        $this->assertStringContainsString('কুরিয়ার · Steadfast', $html);
        $this->assertStringContainsString('Steadfast-এ পাঠান', $html);
        $this->assertStringContainsString('হাতে কনসাইনমেন্ট যোগ করুন', $html);
        $this->assertStringContainsString('এই অর্ডারে বকেয়া: ৳১,০৮০', $html);
        $this->assertStringContainsString('value="1080.00"', $html); // input values keep English digits
        $this->assertStringContainsString('value="01712345678"', $html);
        $this->assertStringContainsString('হোল্ডে আছে', $html);    // courier status select options
        $this->assertStringNotContainsString('Enter consignment manually', $html);
        $this->assertStringNotContainsString('Recipient mobile', $html);
    }

    public function test_flash_messages_and_errors_in_bangla(): void
    {
        $this->configureSteadfast(enabled: false);
        $order = $this->confirmedOrder();
        $admin = $this->courierAdmin();

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.courier.manual', $order), ['consignment_id' => '998877', 'tracking_code' => 'ABC123'])
            ->assertSessionHas('message', 'কনসাইনমেন্ট 998877 সেভ হয়েছে।');

        app()->setLocale('bn');
        $this->assertSame('এই অর্ডারে আগে থেকেই কুরিয়ার কনসাইনমেন্ট আছে।', CourierException::alreadyBooked()->getMessage());
        $this->assertSame('বুক হয়েছে', ShipmentStatus::Booked->label());
        $this->assertSame('রিভিউতে আছে', CourierStatus::label('in_review'));
        $this->assertSame('Some New Status', CourierStatus::label('some_new_status'));
    }

    public function test_test_connection_flash_in_bangla(): void
    {
        $this->configureSteadfast();
        Http::fake([self::BASE.'/get_balance' => Http::response(['status' => 200, 'current_balance' => 1520])]);

        $this->actingAs($this->courierAdmin(['courier.view', 'settings.view']), 'admin')->withSession(['locale' => 'bn'])
            ->from(route('admin.courier.accounts.index'))
            ->post(route('admin.courier.test-connection'))
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'Steadfast-এর সাথে সংযোগ হয়েছে।') && str_contains($m, '৳১,৫২০'));
    }

    public function test_tracking_api_courier_block_follows_accept_language(): void
    {
        $shipment = CourierShipment::factory()->booked('in_review')->create();
        $token = $shipment->order->tracking_token;

        $this->withHeader('Accept-Language', 'bn')
            ->getJson(route('api.v1.orders.track', $token))
            ->assertOk()
            ->assertHeader('Content-Language', 'bn')
            ->assertJsonPath('data.shipment.status', 'রিভিউতে আছে')
            ->assertJsonPath('data.shipment.tracking_code', $shipment->tracking_code)
            ->assertJsonPath('data.status.value', 'confirmed');

        $this->withHeader('Accept-Language', 'en')
            ->getJson(route('api.v1.orders.track', $token))
            ->assertOk()
            ->assertJsonPath('data.shipment.status', 'In review');

        $this->withHeader('Accept-Language', 'bn')
            ->getJson(route('api.v1.orders.track', str_repeat('x', 40)))
            ->assertNotFound()
            ->assertJsonPath('message', 'খুঁজে পাওয়া যায়নি।');
    }

    public function test_api_envelope_default_messages_follow_the_locale(): void
    {
        $api = new class
        {
            use ApiResponseTrait;
        };
        $this->assertSame('OK', $api::buildSuccessPayload()['message']);
        $this->assertSame('Something went wrong.', $api::buildErrorPayload()['message']);

        app()->setLocale('bn');
        $this->assertSame('সফল হয়েছে', $api::buildSuccessPayload()['message']);
        $this->assertSame('কিছু একটা সমস্যা হয়েছে।', $api::buildErrorPayload()['message']);
        app()->setLocale('en');
    }
}
