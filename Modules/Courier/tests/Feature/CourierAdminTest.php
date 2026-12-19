<?php

namespace Modules\Courier\Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\ShipmentService;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Tests\TestCase;

class CourierAdminTest extends TestCase
{
    use CourierTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function renderPanel(Order $order, array $permissions = ['courier.view', 'courier.book', 'courier.sync', 'settings.view']): string
    {
        $admin = $this->courierAdmin($permissions);
        Auth::shouldUse('admin');
        $this->actingAs($admin, 'admin');

        return view('courier::admin.partials.order-panel', ['order' => $order->fresh()])->render();
    }

    public function test_shipments_page_lists_and_filters(): void
    {
        $this->configureSteadfast();
        $booked = CourierShipment::factory()->booked('hold')->create();
        $failed = CourierShipment::factory()->create(['last_error' => 'Steadfast is not responding properly (HTTP 500).']);
        $admin = $this->courierAdmin(['courier.view']);

        $this->actingAs($admin, 'admin')->get(route('admin.courier.index'))
            ->assertOk()
            ->assertSee($booked->invoice)
            ->assertSee($failed->invoice)
            ->assertSee('https://steadfast.com.bd/t/'.$booked->tracking_code, false)
            ->assertSee('On hold');

        $this->actingAs($admin, 'admin')->get(route('admin.courier.index', ['status' => 'failed']))
            ->assertOk()->assertSee($failed->invoice)->assertDontSee($booked->invoice);

        $this->actingAs($admin, 'admin')->get(route('admin.courier.index', ['courier_status' => 'hold']))
            ->assertOk()->assertSee($booked->invoice)->assertDontSee($failed->invoice);

        $this->actingAs($admin, 'admin')->get(route('admin.courier.index', ['from' => now()->addDay()->toDateString()]))
            ->assertOk()->assertDontSee($booked->invoice);

        $this->actingAs($admin, 'admin')->get(route('admin.courier.index', ['q' => $booked->consignment_id]))
            ->assertOk()->assertSee($booked->invoice)->assertDontSee($failed->invoice);
    }

    public function test_shipments_page_warns_when_not_configured(): void
    {
        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')
            ->get(route('admin.courier.index'))
            ->assertOk()
            ->assertSee('Set up Steadfast in Courier accounts')
            ->assertSee(route('admin.courier.accounts.index'), false)
            ->assertDontSee('/admin/settings/courier', false);
    }

    public function test_view_response_returns_redacted_json(): void
    {
        $this->configureSteadfast();
        $order = $this->confirmedOrder();
        $reply = $this->createOrderReply($order);
        $reply['echo'] = self::API_KEY;
        Http::fake([self::BASE.'/create_order' => Http::response($reply)]);
        $shipment = app(ShipmentService::class)->book($order, $this->courierAdmin());

        $response = $this->actingAs($this->courierAdmin(['courier.view']), 'admin')
            ->getJson(route('admin.courier.show', $shipment))
            ->assertOk()
            ->assertJsonPath('data.request.headers.Api-Key', '[redacted]')
            ->assertJsonPath('data.response.consignment.tracking_code', '15BAEB8A');

        $this->assertStringNotContainsString(self::API_KEY, $response->getContent());
        $this->assertStringNotContainsString(self::SECRET_KEY, $response->getContent());

        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')
            ->get(route('admin.courier.show', $shipment))
            ->assertOk()
            ->assertSee('[redacted]')
            ->assertDontSee(self::SECRET_KEY);
    }

    public function test_refresh_status_from_the_admin(): void
    {
        $this->configureSteadfast();
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        $shipment = CourierShipment::factory()->forOrder($order)->booked()->create();
        Http::fake([self::BASE.'/status_by_cid/*' => Http::response(['status' => 200, 'delivery_status' => 'delivered_approval_pending'])]);

        $this->actingAs($this->courierAdmin(['courier.sync']), 'admin')
            ->from(route('admin.courier.index'))
            ->post(route('admin.courier.refresh', $shipment))
            ->assertRedirect(route('admin.courier.index'))
            ->assertSessionHas('alert-type', 'success')
            ->assertSessionHas('message', 'Courier status: Delivered (approval pending).');

        $this->assertSame('delivered_approval_pending', $shipment->fresh()->courier_status);
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status); // approval pending is informational
    }

    public function test_refresh_without_consignment_reports_an_error(): void
    {
        $this->configureSteadfast();
        $shipment = CourierShipment::factory()->create(); // failed
        Http::fake();

        $this->actingAs($this->courierAdmin(['courier.sync']), 'admin')
            ->post(route('admin.courier.refresh', $shipment))
            ->assertSessionHas('alert-type', 'error');

        Http::assertNothingSent();
    }

    public function test_order_panel_when_not_configured_links_to_courier_accounts_and_keeps_manual_entry(): void
    {
        $html = $this->renderPanel($this->confirmedOrder());

        $this->assertStringContainsString('Set up Steadfast in Courier accounts', $html);
        $this->assertStringContainsString(route('admin.courier.accounts.index'), $html);
        $this->assertStringNotContainsString('/admin/settings/courier', $html);
        $this->assertStringNotContainsString('Send to Steadfast</button>', $html);
        $this->assertStringContainsString('Enter consignment manually', $html);
    }

    public function test_order_panel_offers_send_when_configured(): void
    {
        $this->configureSteadfast();
        $order = $this->confirmedOrder();

        $html = $this->renderPanel($order);

        $this->assertStringContainsString('Send to Steadfast', $html);
        $this->assertStringContainsString(route('admin.courier.book', $order), $html);
        $this->assertStringContainsString('Mark the order as shipped after booking', $html);
        $this->assertStringContainsString('data-busy-text="Sending…"', $html);
    }

    public function test_order_panel_hides_actions_without_permission(): void
    {
        $this->configureSteadfast();
        $html = $this->renderPanel($this->confirmedOrder(), ['courier.view']);

        $this->assertStringNotContainsString(route('admin.courier.book', Order::first()), $html);
        $this->assertStringNotContainsString('Enter consignment manually', $html);
    }

    public function test_order_panel_shows_booking_in_progress_as_disabled(): void
    {
        $this->configureSteadfast();
        $order = $this->confirmedOrder();
        CourierShipment::factory()->forOrder($order)->create(['status' => ShipmentStatus::Booking]);

        $html = $this->renderPanel($order);

        $this->assertMatchesRegularExpression('/<button[^>]*disabled[^>]*>.*Booking…/s', $html);
    }

    public function test_order_panel_shows_booked_tracking_and_failed_retry(): void
    {
        $this->configureSteadfast();
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        $shipment = CourierShipment::factory()->forOrder($order)->booked()->create();

        $html = $this->renderPanel($order);
        $this->assertStringContainsString('https://steadfast.com.bd/t/'.$shipment->tracking_code, $html);
        $this->assertStringContainsString(route('admin.courier.refresh', $shipment), $html);
        $this->assertStringNotContainsString('Enter consignment manually', $html);

        $failedOrder = $this->confirmedOrder();
        CourierShipment::factory()->forOrder($failedOrder)->create(['last_error' => 'Steadfast is rate limiting requests.']);
        $html = $this->renderPanel($failedOrder);
        $this->assertStringContainsString('Retry booking', $html);
        $this->assertStringContainsString('Steadfast is rate limiting requests.', $html);
        $this->assertStringContainsString(route('admin.courier.retry', $failedOrder), $html);
    }

    public function test_order_panel_alerts_when_the_courier_cancelled(): void
    {
        $this->configureSteadfast();
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        CourierShipment::factory()->forOrder($order)->booked('cancelled')->create(['status' => ShipmentStatus::Cancelled]);

        $html = $this->renderPanel($order);

        $this->assertStringContainsString('Steadfast cancelled this consignment.', $html);
        $this->assertStringContainsString('not</em> cancelled automatically', $html);
    }

    public function test_test_connection_reports_the_balance(): void
    {
        $this->configureSteadfast();
        Http::fake([self::BASE.'/get_balance' => Http::response(['status' => 200, 'current_balance' => 1520])]);

        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')
            ->from(route('admin.courier.accounts.index'))
            ->post(route('admin.courier.test-connection'))
            ->assertRedirect(route('admin.courier.accounts.index'))
            ->assertSessionHas('alert-type', 'success')
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'Connected to Steadfast') && str_contains($m, '1,520'));

        Http::assertSent(fn ($r) => $r->url() === self::BASE.'/get_balance' && $r->hasHeader('Secret-Key', self::SECRET_KEY));
    }

    public function test_test_connection_failure_and_missing_credentials(): void
    {
        $admin = $this->courierAdmin(['courier.view']);
        Http::fake([self::BASE.'/get_balance' => Http::response(['message' => 'Unauthorized'], 401)]);

        $this->actingAs($admin, 'admin')->post(route('admin.courier.test-connection'))
            ->assertSessionHas('message', 'Save the Steadfast API key and secret key first.');
        Http::assertNothingSent();

        $this->configureSteadfast();
        $this->actingAs($admin, 'admin')->post(route('admin.courier.test-connection'))
            ->assertSessionHas('alert-type', 'error');
    }

    public function test_courier_settings_tab_is_gone(): void
    {
        $admin = $this->courierAdmin(['settings.view', 'courier.view']);

        // Courier keys live under Courier → Courier accounts now.
        $this->actingAs($admin, 'admin')->get('/admin/settings/courier')->assertNotFound();
        $this->actingAs($admin, 'admin')->get(route('admin.settings.edit', 'general'))
            ->assertOk()
            ->assertDontSee('Test connection')
            ->assertDontSee('/admin/settings/courier', false);
    }

    public function test_public_tracking_shows_the_courier_block(): void
    {
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        $this->assertNull(app(ShipmentTrackingProvider::class)->forOrder($order));

        $shipment = CourierShipment::factory()->forOrder($order)->booked('in_review')->create();

        $block = app(ShipmentTrackingProvider::class)->forOrder($order);
        $this->assertSame([
            'provider' => 'Steadfast',
            'tracking_code' => $shipment->tracking_code,
            'status' => 'In review',
            'tracking_url' => 'https://steadfast.com.bd/t/'.$shipment->tracking_code,
        ], $block);

        $this->get(route('shop.track', $order->tracking_token))->assertOk()->assertSee($shipment->tracking_code);
    }

    public function test_failed_shipments_are_not_shown_publicly(): void
    {
        $order = Order::factory()->status(OrderStatus::Confirmed)->create();
        CourierShipment::factory()->forOrder($order)->create();

        $this->assertNull(app(ShipmentTrackingProvider::class)->forOrder($order));
    }
}
