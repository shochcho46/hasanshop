<?php

namespace Modules\Courier\Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Illuminate\Validation\ValidationException;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Enums\StatusLogSource;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Models\CourierStatusLog;
use Modules\Courier\Services\ShipmentService;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Tests\TestCase;

/** SPEC P18 #17: a courier booking is never duplicated; booking never marks the order delivered. */
class ShipmentBookingTest extends TestCase
{
    use CourierTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->configureSteadfast();
    }

    private function service(): ShipmentService
    {
        return app(ShipmentService::class);
    }

    public function test_booking_a_confirmed_order_stores_consignment_tracking_and_response(): void
    {
        $order = $this->confirmedOrder(['customer_note' => 'Call before delivery']);
        $this->fakeBookingSuccess($order);

        $shipment = $this->service()->book($order, $this->courierAdmin());

        $this->assertSame(ShipmentStatus::Booked, $shipment->status);
        $this->assertSame('1424107', $shipment->consignment_id);
        $this->assertSame('15BAEB8A', $shipment->tracking_code);
        $this->assertSame('in_review', $shipment->courier_status);
        $this->assertSame($order->order_number, $shipment->invoice);
        $this->assertSame('1080.00', $shipment->cod_amount);
        $this->assertSame(1, $shipment->attempts);
        $this->assertNotNull($shipment->booked_at);
        $this->assertNull($shipment->last_error);
        $this->assertSame('1424107', (string) $shipment->response_payload['consignment']['consignment_id']);
        $this->assertSame('https://steadfast.com.bd/t/15BAEB8A', $shipment->trackingUrl());

        Http::assertSent(function (Request $request) use ($order) {
            return $request->url() === self::BASE.'/create_order'
                && $request->method() === 'POST'
                && $request->hasHeader('Api-Key', self::API_KEY)
                && $request->hasHeader('Secret-Key', self::SECRET_KEY)
                && $request['invoice'] === $order->order_number
                && $request['recipient_name'] === 'Rahim Uddin'
                && $request['recipient_phone'] === '01712345678'
                && $request['recipient_address'] === 'House 1, Road 2, Dhanmondi, Dhaka'
                && $request['cod_amount'] == 1080
                && $request['note'] === 'Call before delivery';
        });

        $log = CourierStatusLog::sole();
        $this->assertSame(StatusLogSource::Api, $log->source);
        $this->assertSame('in_review', $log->status);
    }

    public function test_booking_twice_makes_one_api_call_and_one_shipment(): void
    {
        $order = $this->confirmedOrder();
        $this->fakeBookingSuccess($order);
        $admin = $this->courierAdmin();

        $first = $this->service()->book($order, $admin);
        $second = $this->service()->book($order, $admin);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, CourierShipment::count());
        Http::assertSentCount(1);

        // Double click through the admin endpoint as well.
        $this->actingAs($admin, 'admin')->post(route('admin.courier.book', $order))->assertRedirect();
        $this->actingAs($admin, 'admin')->post(route('admin.courier.book', $order))->assertRedirect();

        $this->assertSame(1, CourierShipment::count());
        Http::assertSentCount(1);
    }

    public function test_a_booking_in_progress_is_rejected_with_409(): void
    {
        $order = $this->confirmedOrder();
        CourierShipment::factory()->forOrder($order)->create(['status' => ShipmentStatus::Booking, 'attempts' => 1]);
        Http::fake();

        try {
            $this->service()->book($order, $this->courierAdmin());
            $this->fail('Expected a 409.');
        } catch (CourierException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }

        Http::assertNothingSent();
    }

    public function test_a_stale_booking_row_can_be_retried(): void
    {
        $order = $this->confirmedOrder();
        $stale = CourierShipment::factory()->forOrder($order)->create(['status' => ShipmentStatus::Booking, 'attempts' => 1]);
        CourierShipment::query()->whereKey($stale->id)->update(['updated_at' => now()->subMinutes(5)]);
        $this->fakeBookingSuccess($order);

        $shipment = $this->service()->book($order, $this->courierAdmin());

        $this->assertSame(ShipmentStatus::Booked, $shipment->status);
        $this->assertSame(2, $shipment->attempts);
    }

    public function test_booking_a_pending_order_is_rejected(): void
    {
        $order = Order::factory()->create(); // pending
        Http::fake();

        try {
            $this->service()->book($order, $this->courierAdmin());
            $this->fail('Expected a 422.');
        } catch (CourierException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        $this->assertSame(0, CourierShipment::count());
        Http::assertNothingSent();

        $this->actingAs($this->courierAdmin(), 'admin')
            ->from('/admin/somewhere')
            ->post(route('admin.courier.book', $order))
            ->assertRedirect('/admin/somewhere')
            ->assertSessionHas('alert-type', 'error');

        $this->assertSame(0, CourierShipment::count());
    }

    public function test_a_shipped_order_without_a_previous_attempt_cannot_be_booked(): void
    {
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        Http::fake();

        $this->expectException(CourierException::class);
        $this->service()->book($order, $this->courierAdmin());
    }

    public function test_api_500_marks_failed_then_retry_succeeds_with_two_attempts(): void
    {
        $order = $this->confirmedOrder();
        Http::fake([
            self::BASE.'/create_order' => Http::sequence()
                ->push(['message' => 'Server Error'], 500)
                ->push($this->createOrderReply($order)),
        ]);
        $admin = $this->courierAdmin();

        $failed = $this->service()->book($order, $admin);

        $this->assertSame(ShipmentStatus::Failed, $failed->status);
        $this->assertSame(1, $failed->attempts);
        $this->assertStringContainsString('HTTP 500', $failed->last_error);
        $this->assertNull($failed->consignment_id);

        $retried = $this->service()->retry($failed, $admin);

        $this->assertSame(ShipmentStatus::Booked, $retried->status);
        $this->assertSame(2, $retried->attempts);
        $this->assertSame('1424107', $retried->consignment_id);
        $this->assertNull($retried->last_error);
        $this->assertSame(1, CourierShipment::count());
        Http::assertSentCount(2);
    }

    public function test_retry_through_the_admin_endpoint(): void
    {
        $order = $this->confirmedOrder();
        Http::fake([
            self::BASE.'/create_order' => Http::sequence()
                ->push(['status' => 400, 'message' => 'Validation failed', 'errors' => ['recipient_phone' => ['The recipient phone must be 11 digits.']]], 200)
                ->push($this->createOrderReply($order)),
        ]);
        $admin = $this->courierAdmin();

        $this->actingAs($admin, 'admin')->post(route('admin.courier.book', $order))->assertSessionHas('alert-type', 'error');
        $shipment = CourierShipment::sole();
        $this->assertSame(ShipmentStatus::Failed, $shipment->status);
        $this->assertStringContainsString('The recipient phone must be 11 digits.', $shipment->last_error);

        $this->actingAs($admin, 'admin')->post(route('admin.courier.retry', $order))->assertSessionHas('alert-type', 'success');
        $this->assertSame(ShipmentStatus::Booked, $shipment->fresh()->status);
        $this->assertSame(2, $shipment->fresh()->attempts);
    }

    public function test_connection_errors_fail_cleanly_with_a_friendly_message(): void
    {
        Sleep::fake();
        $order = $this->confirmedOrder();
        Http::fake([self::BASE.'/*' => Http::failedConnection()]);

        $shipment = $this->service()->book($order, $this->courierAdmin());

        $this->assertSame(ShipmentStatus::Failed, $shipment->status);
        $this->assertStringContainsString('Could not reach Steadfast', $shipment->last_error);
        Http::assertSentCount(2); // retried once on a connection error only
    }

    public function test_booking_does_not_mark_the_order_delivered(): void
    {
        $order = $this->confirmedOrder();
        $this->fakeBookingSuccess($order);

        $this->service()->book($order, $this->courierAdmin());

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::Confirmed, $fresh->status);
        $this->assertNull($fresh->delivered_at);
        $this->assertSame(PaymentStatus::Unpaid, $fresh->payment_status);
    }

    public function test_mark_as_shipped_moves_the_order_to_shipped_only(): void
    {
        $order = $this->confirmedOrder();
        $this->fakeBookingSuccess($order);
        $admin = $this->courierAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.courier.book', $order), ['mark_shipped' => '1'])
            ->assertSessionHas('alert-type', 'success');

        $fresh = $order->fresh();
        $this->assertSame(OrderStatus::Shipped, $fresh->status);
        $this->assertNull($fresh->delivered_at);
        $history = $fresh->histories()->get()->last();
        $this->assertSame('admin', $history->changed_by_type);
        $this->assertSame($admin->id, $history->changed_by_id);
        $this->assertStringContainsString('1424107', $history->note);
    }

    public function test_credentials_never_appear_in_stored_payloads_or_logs(): void
    {
        $order = $this->confirmedOrder();
        // Even if the courier echoed a credential back, it must not be stored.
        $reply = $this->createOrderReply($order);
        $reply['debug'] = ['api_key' => self::API_KEY, 'echo' => 'used '.self::SECRET_KEY];
        Http::fake([self::BASE.'/create_order' => Http::response($reply)]);

        $shipment = $this->service()->book($order, $this->courierAdmin());

        $stored = json_encode([$shipment->request_payload, $shipment->response_payload, CourierStatusLog::pluck('payload')->all()]);
        $this->assertStringNotContainsString(self::API_KEY, $stored);
        $this->assertStringNotContainsString(self::SECRET_KEY, $stored);
        $this->assertSame('[redacted]', $shipment->request_payload['headers']['Api-Key']);
        $this->assertSame('[redacted]', $shipment->request_payload['headers']['Secret-Key']);
        $this->assertSame($order->order_number, $shipment->request_payload['body']['invoice']);

        // And the raw DB column, too.
        $raw = \DB::table('courier_shipments')->value('request_payload').\DB::table('courier_shipments')->value('response_payload');
        $this->assertStringNotContainsString(self::API_KEY, $raw);
        $this->assertStringNotContainsString(self::SECRET_KEY, $raw);
    }

    public function test_cod_is_the_outstanding_amount(): void
    {
        $paidOnline = $this->confirmedOrder(['payment_method' => 'online', 'payment_status' => PaymentStatus::Paid, 'paid_amount' => '1080.00']);
        $partial = $this->confirmedOrder(['paid_amount' => '300.50']);

        $this->assertSame('0.00', $this->service()->bookingData($paidOnline)['cod_amount']);
        $this->assertSame('779.50', $this->service()->bookingData($partial)['cod_amount']);
    }

    public function test_admin_overrides_are_validated_and_sent(): void
    {
        $order = $this->confirmedOrder(['customer_note' => 'Gate 2']);
        $this->fakeBookingSuccess($order);

        try {
            $this->service()->book($order, $this->courierAdmin(), ['recipient_phone' => '12345']);
            $this->fail('Expected a validation error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('recipient_phone', $e->errors());
        }
        Http::assertNothingSent();

        $this->actingAs($this->courierAdmin(), 'admin')
            ->post(route('admin.courier.book', $order), ['cod_amount' => 'abc'])
            ->assertSessionHasErrorsIn('courier', 'cod_amount');

        $shipment = $this->service()->book($order, $this->courierAdmin(), [
            'recipient_name' => 'Karim',
            'recipient_phone' => '+880 1812-345678',
            'recipient_address' => 'New address, Mirpur',
            'cod_amount' => '500',
            'note' => 'Fragile',
        ]);

        $this->assertSame('500.00', $shipment->cod_amount);
        Http::assertSent(fn (Request $r) => $r['recipient_name'] === 'Karim'
            && $r['recipient_phone'] === '01812345678'
            && $r['recipient_address'] === 'New address, Mirpur'
            && $r['cod_amount'] == 500
            && $r['note'] === 'Gate 2 | Fragile');
    }

    public function test_a_too_long_order_address_must_be_shortened(): void
    {
        $order = $this->confirmedOrder(['customer_address' => str_repeat('a', 300)]);
        Http::fake();

        $this->actingAs($this->courierAdmin(), 'admin')
            ->post(route('admin.courier.book', $order))
            ->assertSessionHasErrorsIn('courier', 'recipient_address');

        Http::assertNothingSent();
        $this->assertSame(0, CourierShipment::count());
    }

    public function test_not_configured_reports_cleanly_without_an_api_call(): void
    {
        $this->configureSteadfast(enabled: false);
        $order = $this->confirmedOrder();
        Http::fake();

        $this->actingAs($this->courierAdmin(), 'admin')
            ->post(route('admin.courier.book', $order))
            ->assertSessionHas('alert-type', 'error')
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'not enabled'));

        Http::assertNothingSent();
        $this->assertSame(0, CourierShipment::count());
    }

    public function test_manual_entry_fallback(): void
    {
        $this->configureSteadfast(enabled: false); // works even when the API is not configured
        $order = $this->confirmedOrder();
        $admin = $this->courierAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.courier.manual', $order), ['consignment_id' => '998877', 'tracking_code' => 'ABC123', 'mark_shipped' => '1'])
            ->assertSessionHas('alert-type', 'success');

        $shipment = CourierShipment::sole();
        $this->assertSame(ShipmentStatus::Manual, $shipment->status);
        $this->assertSame('998877', $shipment->consignment_id);
        $this->assertSame('ABC123', $shipment->tracking_code);
        $this->assertSame(StatusLogSource::Manual, CourierStatusLog::sole()->source);
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        // A later booking click returns the manual consignment, no API call.
        Http::fake();
        $this->configureSteadfast();
        $this->assertTrue($this->service()->book($order->fresh(), $admin)->is($shipment));
        Http::assertNothingSent();
    }

    public function test_manual_entry_cannot_overwrite_an_api_booking(): void
    {
        $order = $this->confirmedOrder();
        CourierShipment::factory()->forOrder($order)->booked()->create();

        $this->expectException(CourierException::class);
        $this->service()->manual($order, ['consignment_id' => '1', 'tracking_code' => 'X']);
    }

    public function test_manual_entry_validation(): void
    {
        $order = $this->confirmedOrder();

        $this->actingAs($this->courierAdmin(), 'admin')
            ->post(route('admin.courier.manual', $order), ['consignment_id' => '', 'tracking_code' => 'bad code!'])
            ->assertSessionHasErrorsIn('courier', ['consignment_id', 'tracking_code']);
    }

    public function test_a_courier_cancelled_shipment_is_not_rebooked_automatically(): void
    {
        $order = $this->confirmedOrder();
        CourierShipment::factory()->forOrder($order)->booked('cancelled')->create(['status' => ShipmentStatus::Cancelled]);
        Http::fake();

        $this->expectException(CourierException::class);
        try {
            $this->service()->book($order, $this->courierAdmin());
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_courier_actions_need_permissions(): void
    {
        $order = $this->confirmedOrder();
        $shipment = CourierShipment::factory()->forOrder($order)->booked()->create();
        $viewer = $this->courierAdmin(['courier.view']);
        Http::fake();

        $this->actingAs($viewer, 'admin')->post(route('admin.courier.book', $order))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.courier.retry', $order))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.courier.manual', $order), ['consignment_id' => '1', 'tracking_code' => 'X'])->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.courier.refresh', $shipment))->assertForbidden();

        $nobody = $this->courierAdmin([]);
        $this->actingAs($nobody, 'admin')->get(route('admin.courier.index'))->assertForbidden();

        auth('admin')->logout();
        $this->post(route('admin.courier.book', $order))->assertRedirect(route('adminLogin'));

        Http::assertNothingSent();
    }
}
