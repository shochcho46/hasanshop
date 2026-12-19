<?php

namespace Modules\Courier\Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Models\CourierStatusLog;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Tests\TestCase;

class CourierToolsAdminTest extends TestCase
{
    use CourierTestHelpers, RefreshDatabase;

    private const ALL = ['courier.view', 'courier.book', 'courier.sync', 'payments.view', 'settings.edit'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->steadfastAccount();
    }

    private function admin(array $permissions = self::ALL)
    {
        return $this->courierAdmin($permissions);
    }

    public function test_dashboard_shows_balance_states_and_stats(): void
    {
        Http::fake([
            self::BASE.'/get_balance' => Http::response(['status' => 200, 'current_balance' => 4321]),
            self::BASE.'/parcel_states' => Http::response(['status' => 200, 'data' => [
                'in_review' => ['count' => 3, 'cod' => 2400],
                'delivery_processing' => ['count' => 5, 'cod' => 6100],
            ]]),
            self::BASE.'/stats*' => Http::response(['status' => 200, 'data' => ['delivered' => ['count' => 40, 'cod' => 52000], 'cancelled' => ['count' => 2]]]),
        ]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.dashboard', ['from' => '2026-12-01', 'to' => '2026-12-19']))
            ->assertOk()
            ->assertSee('৳4,321')
            ->assertSee('In Review')
            ->assertSee(route('admin.courier.parcels', ['state' => 'delivery_processing']), false)
            ->assertSee('Delivered');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/stats?') && str_contains($r->url(), 'start_date=2026-12-01') && str_contains($r->url(), 'end_date=2026-12-19'));
    }

    public function test_dashboard_rejects_a_bad_date_range(): void
    {
        Http::fake();

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.dashboard', ['from' => '2026-12-19', 'to' => '2026-12-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_parcels_in_a_state_render_as_a_table_with_paging(): void
    {
        Http::fake([self::BASE.'/parcel_states/in_review*' => Http::response(['status' => 200, 'data' => [
            ['consignment_id' => 9001, 'invoice' => 'ORD-202612-00001', 'cod_amount' => 1200, 'some_new_field' => 'shown as is'],
        ]])]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.parcels', ['state' => 'in_review', 'page' => 2]))
            ->assertOk()->assertSee('ORD-202612-00001')->assertSee('Some New Field')->assertSee('shown as is')->assertSee('Previous');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'parcel_states/in_review?page=2'));
    }

    public function test_fraud_check_shows_the_customers_record(): void
    {
        Http::fake([self::BASE.'/fraud_check/score/*' => Http::response([
            'status' => 200, 'total_parcels' => 20, 'total_delivered' => 15, 'total_cancelled' => 5,
            'reports' => [['merchant' => 'Shop A', 'note' => 'Refused delivery']],
        ])]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.fraud', ['phone' => '+8801712345678']))
            ->assertOk()->assertSee('75%')->assertSee('Total Delivered')->assertSee('Refused delivery');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/fraud_check/score/01712345678'));

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.fraud', ['phone' => '123']))->assertSessionHasErrors('phone');
    }

    public function test_delivery_areas_are_cached_for_a_day(): void
    {
        Http::fake([self::BASE.'/police_stations' => Http::response(['status' => 200, 'data' => [['name' => 'Dhanmondi', 'district' => 'Dhaka']]])]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.police-stations'))->assertOk()->assertSee('Dhanmondi');
        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.police-stations'))->assertOk()->assertSee('Dhanmondi');

        Http::assertSentCount(1);
    }

    public function test_a_return_request_is_sent_and_logged_on_our_parcel(): void
    {
        $shipment = CourierShipment::factory()->booked()->create();
        Http::fake([
            self::BASE.'/create_return_request' => Http::response(['status' => 200, 'message' => 'Return request created.', 'id' => 77]),
            self::BASE.'/get_return_requests*' => Http::response(['status' => 200, 'data' => [['id' => 77, 'consignment_id' => (int) $shipment->consignment_id, 'status' => 'pending']]]),
            self::BASE.'/get_return_request/77' => Http::response(['status' => 200, 'data' => ['id' => 77, 'reason' => 'Customer changed mind']]),
        ]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.returns.create', ['consignment_id' => $shipment->consignment_id]))
            ->assertOk()->assertSee($shipment->consignment_id);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.courier.returns.store'), ['consignment_id' => $shipment->consignment_id, 'reason' => 'Customer changed mind'])
            ->assertRedirect(route('admin.courier.returns.index', ['account' => $shipment->courier_account_id ?? 1]))
            ->assertSessionHas('message', 'Return request created.');

        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/create_return_request') && $r['consignment_id'] === $shipment->consignment_id && $r['reason'] === 'Customer changed mind');
        $this->assertStringContainsString('Return requested', CourierStatusLog::sole()->message);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.returns.index'))
            ->assertOk()->assertSee(route('admin.courier.returns.show', ['id' => 77, 'account' => 1]), false);
        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.returns.show', 77))->assertOk()->assertSee('Customer changed mind');

        $this->actingAs($this->admin(), 'admin')->post(route('admin.courier.returns.store'), ['reason' => 'x'])->assertSessionHasErrors('consignment_id');
    }

    public function test_a_pickup_request_shows_the_couriers_error_when_rejected(): void
    {
        Http::fake([self::BASE.'/create_pickup_request' => Http::sequence()
            ->push(['status' => 422, 'message' => 'Validation failed', 'errors' => ['pickup_address' => ['The pickup address is invalid.']]], 422)
            ->push(['status' => 200, 'message' => 'Pickup request placed.'])]);

        $this->actingAs($this->admin(), 'admin')->post(route('admin.courier.pickups.store'), ['pickup_address' => 'Mirpur'])
            ->assertSessionHas('alert-type', 'error')
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'The pickup address is invalid.'));

        $this->actingAs($this->admin(), 'admin')->post(route('admin.courier.pickups.store'), ['pickup_address' => 'Mirpur 10, Dhaka', 'note' => 'After 3pm'])
            ->assertSessionHas('message', 'Pickup request placed.');
    }

    public function test_payouts_list_and_detail_match_our_orders(): void
    {
        $shipment = CourierShipment::factory()->booked('delivered')->create();
        Http::fake([
            self::BASE.'/payments/55' => Http::response(['status' => 200, 'data' => ['id' => 55, 'amount' => 9800, 'consignments' => [
                ['consignment_id' => (int) $shipment->consignment_id, 'cod_amount' => 1080],
                ['consignment_id' => 123, 'cod_amount' => 500],
            ]]]),
            self::BASE.'/payments*' => Http::response(['status' => 200, 'data' => [['id' => 55, 'amount' => 9800, 'created_at' => '2026-12-18']]]),
        ]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.payouts.index'))->assertOk()->assertSee('9800');
        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.payouts.show', 55))
            ->assertOk()->assertSee($shipment->order->order_number);

        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')->get(route('admin.courier.payouts.index'))->assertForbidden();
    }

    public function test_tracking_history_and_return_status_for_a_shipment(): void
    {
        $shipment = CourierShipment::factory()->booked()->create();
        Http::fake([
            self::BASE.'/trackings_by_invoice/*' => Http::response(['status' => 200, 'data' => [['status' => 'in_review', 'message' => 'Parcel created'], ['status' => 'pending', 'message' => 'Picked up by rider']]]),
            self::BASE.'/status_with_return_status_by_cid/*' => Http::response(['status' => 200, 'delivery_status' => 'cancelled', 'return_status' => 'cancelled_return_rider_assigned']),
        ]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.show', $shipment))
            ->assertOk()->assertSee(route('admin.courier.tracking', $shipment), false);
        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.tracking', $shipment))->assertOk()->assertSee('Picked up by rider');
        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.return-status', $shipment))->assertOk()->assertSee('cancelled_return_rider_assigned');
    }

    public function test_api_failures_are_friendly_and_never_leak_keys(): void
    {
        Http::fake([
            self::BASE.'/get_balance' => Http::response(['message' => 'Unauthorized'], 401),
            self::BASE.'/parcel_states' => Http::response(['message' => 'Too many'], 429),
            self::BASE.'/stats*' => Http::response('<html>oops acct-api-key-AAAA-1111</html>', 500),
        ]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.courier.dashboard'))
            ->assertOk()
            ->assertSee('Steadfast is limiting requests')
            ->assertSee('Steadfast is not responding properly')
            ->assertDontSee('acct-api-key-AAAA-1111');
    }

    public function test_tool_pages_need_permissions_and_the_sidebar_lists_them(): void
    {
        Http::fake();
        $viewer = $this->courierAdmin(['courier.view']);

        $this->actingAs($viewer, 'admin')->get(route('admin.courier.pickups.create'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.courier.returns.store'), ['consignment_id' => '1'])->assertForbidden();
        $this->actingAs($this->courierAdmin([]), 'admin')->get(route('admin.courier.fraud'))->assertForbidden();

        $this->actingAs($viewer, 'admin')->get(route('admin.courier.fraud'))
            ->assertOk()
            ->assertSee(route('admin.courier.accounts.index'), false)
            ->assertSee(route('admin.courier.dashboard'), false)
            ->assertDontSee(route('admin.courier.bulk.index'), false);
    }
}
