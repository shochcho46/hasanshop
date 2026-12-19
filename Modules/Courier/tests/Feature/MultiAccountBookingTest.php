<?php

namespace Modules\Courier\Tests\Feature;

use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\ShipmentService;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Tests\TestCase;

class MultiAccountBookingTest extends TestCase
{
    use CourierTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_the_default_account_books_with_its_own_keys(): void
    {
        $this->configureSteadfast(); // legacy keys exist too, but the saved account wins
        $account = $this->steadfastAccount();
        $order = $this->confirmedOrder();
        $this->fakeBookingSuccess($order);

        $shipment = app(ShipmentService::class)->book($order, $this->courierAdmin());

        $this->assertSame(ShipmentStatus::Booked, $shipment->status);
        $this->assertSame($account->id, $shipment->courier_account_id);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Api-Key', 'acct-api-key-AAAA-1111') && $r->hasHeader('Secret-Key', 'acct-secret-key-BBBB-2222'));
        Http::assertNotSent(fn (Request $r) => $r->hasHeader('Api-Key', self::API_KEY));
    }

    public function test_the_admin_can_pick_another_account_on_the_order_panel(): void
    {
        $this->steadfastAccount();
        $second = $this->steadfastAccount(['name' => 'Second shop', 'is_default' => false, 'credentials' => ['api_key' => 'second-api-key-9999', 'secret_key' => 'second-secret-8888']]);
        $order = $this->confirmedOrder();
        $this->fakeBookingSuccess($order);

        $this->actingAs($this->courierAdmin(['courier.view', 'courier.book']), 'admin')
            ->post(route('admin.courier.book', $order), ['courier_account_id' => $second->id])
            ->assertSessionHas('alert-type', 'success');

        $this->assertSame($second->id, CourierShipment::sole()->courier_account_id);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Api-Key', 'second-api-key-9999'));
    }

    public function test_the_panel_shows_the_account_choice_only_with_several_accounts(): void
    {
        $this->steadfastAccount();
        $order = $this->confirmedOrder();
        $admin = $this->courierAdmin(['courier.view', 'courier.book']);

        $this->actingAs($admin, 'admin');
        $html = view('courier::admin.partials.order-panel', ['order' => $order])->render();
        $this->assertStringNotContainsString('name="courier_account_id"', $html);

        $this->steadfastAccount(['name' => 'Second shop', 'is_default' => false]);
        $html = view('courier::admin.partials.order-panel', ['order' => $order])->render();
        $this->assertStringContainsString('name="courier_account_id"', $html);
        $this->assertStringContainsString('Second shop', $html);
    }

    public function test_status_sync_uses_the_account_that_booked_the_parcel(): void
    {
        $this->steadfastAccount();
        $other = $this->steadfastAccount(['name' => 'Other', 'is_default' => false, 'credentials' => ['api_key' => 'other-api-key-7777', 'secret_key' => 'other-secret-6666']]);
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        $shipment = CourierShipment::factory()->forOrder($order)->booked()->create(['courier_account_id' => $other->id]);
        Http::fake([self::BASE.'/status_by_cid/*' => Http::response(['status' => 200, 'delivery_status' => 'delivered'])]);

        app(ShipmentService::class)->syncStatus($shipment);

        Http::assertSent(fn (Request $r) => $r->hasHeader('Api-Key', 'other-api-key-7777'));
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_bulk_booking_books_each_order_on_its_own(): void
    {
        $account = $this->steadfastAccount();
        $first = $this->confirmedOrder();
        $second = $this->confirmedOrder(['customer_phone' => '01812345678']);
        $pending = Order::factory()->status(OrderStatus::Pending)->create();
        $alreadyBooked = $this->confirmedOrder();
        CourierShipment::factory()->forOrder($alreadyBooked)->booked()->create();

        Http::fake([self::BASE.'/create_order/bulk-order/extended' => Http::response([
            'status' => 200,
            'data' => [
                ['invoice' => $first->order_number, 'consignment_id' => 5550001, 'tracking_code' => 'TRK0001', 'status' => 'success'],
                ['invoice' => $second->order_number, 'consignment_id' => null, 'status' => 'error', 'error' => 'Invalid recipient phone'],
            ],
        ])]);

        $this->actingAs($this->courierAdmin(['courier.view', 'courier.book']), 'admin')
            ->post(route('admin.courier.bulk.store'), [
                'account' => $account->id,
                'orders' => [$first->id, $second->id, $pending->id, $alreadyBooked->id],
                'mark_shipped' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('courier_bulk_result', fn ($r) => count($r['booked']) === 1 && count($r['failed']) === 1 && count($r['skipped']) === 2);

        $booked = CourierShipment::query()->where('order_id', $first->id)->sole();
        $this->assertSame(ShipmentStatus::Booked, $booked->status);
        $this->assertSame('5550001', $booked->consignment_id);
        $this->assertSame($account->id, $booked->courier_account_id);
        $this->assertSame(OrderStatus::Shipped, $first->fresh()->status);

        $failed = CourierShipment::query()->where('order_id', $second->id)->sole();
        $this->assertSame(ShipmentStatus::Failed, $failed->status);
        $this->assertSame('Invalid recipient phone', $failed->last_error);
        $this->assertSame(OrderStatus::Confirmed, $second->fresh()->status);

        $this->assertNull(CourierShipment::query()->where('order_id', $pending->id)->first());

        // One request, with the parcels as a JSON string in "data".
        Http::assertSentCount(1);
        Http::assertSent(function (Request $r) use ($first) {
            $items = json_decode((string) $r['data'], true);

            return is_array($items) && count($items) === 2 && $items[0]['invoice'] === $first->order_number && $r->hasHeader('Api-Key', 'acct-api-key-AAAA-1111');
        });

        // A second run does not book the booked order again.
        app(ShipmentService::class)->bulkBook(Order::query()->whereKey($first->id)->get(), $account);
        Http::assertSentCount(1);
    }

    public function test_a_failed_bulk_request_marks_every_order_failed(): void
    {
        $account = $this->steadfastAccount();
        $order = $this->confirmedOrder();
        Http::fake([self::BASE.'/create_order/bulk-order/extended' => Http::response(['message' => 'Server error'], 500)]);

        $result = app(ShipmentService::class)->bulkBook([$order], $account);

        $this->assertSame(0, $result->bookedCount());
        $this->assertArrayHasKey($order->order_number, $result->failed);
        $this->assertSame(ShipmentStatus::Failed, CourierShipment::sole()->status);
    }

    public function test_the_bulk_page_lists_only_orders_waiting_for_a_courier(): void
    {
        $this->steadfastAccount();
        $waiting = $this->confirmedOrder();
        $booked = $this->confirmedOrder();
        CourierShipment::factory()->forOrder($booked)->booked()->create();

        $this->actingAs($this->courierAdmin(['courier.view', 'courier.book']), 'admin')
            ->get(route('admin.courier.bulk.index'))
            ->assertOk()->assertSee($waiting->order_number)->assertDontSee($booked->order_number);

        $this->actingAs($this->courierAdmin(['courier.view']), 'admin')->get(route('admin.courier.bulk.index'))->assertForbidden();
    }

    public function test_an_account_webhook_token_updates_that_accounts_parcel(): void
    {
        $account = $this->steadfastAccount();
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        $shipment = CourierShipment::factory()->forOrder($order)->booked()->create(['courier_account_id' => $account->id]);

        $this->postJson(route('webhooks.steadfast'), [
            'notification_type' => 'delivery_status',
            'consignment_id' => (int) $shipment->consignment_id,
            'invoice' => $shipment->invoice,
            'status' => 'delivered',
        ], ['Authorization' => 'Bearer acct-webhook-token-CCCCCCCCCCCC'])
            ->assertOk()->assertJson(['status' => 'success']);

        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
    }

    public function test_an_account_token_cannot_touch_another_accounts_parcel(): void
    {
        $this->steadfastAccount();
        $other = $this->steadfastAccount(['name' => 'Other', 'is_default' => false, 'webhook_token' => 'other-webhook-token-EEEEEEEE']);
        $order = Order::factory()->status(OrderStatus::Shipped)->create();
        $shipment = CourierShipment::factory()->forOrder($order)->booked()->create(['courier_account_id' => $other->id]);

        $this->postJson(route('webhooks.steadfast'), ['consignment_id' => (int) $shipment->consignment_id, 'status' => 'delivered'],
            ['Authorization' => 'Bearer acct-webhook-token-CCCCCCCCCCCC'])->assertOk();

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_account_level_notifications_are_acknowledged(): void
    {
        $this->steadfastAccount();

        $this->postJson(route('webhooks.steadfast'), ['notification_type' => 'payment_made', 'amount' => 5000],
            ['Authorization' => 'Bearer acct-webhook-token-CCCCCCCCCCCC'])
            ->assertOk()->assertExactJson(['status' => 'success', 'message' => 'Webhook received successfully.']);

        $this->postJson(route('webhooks.steadfast'), ['notification_type' => 'payment_made'], ['Authorization' => 'Bearer nope-nope-nope-nope'])
            ->assertStatus(401);
    }
}
