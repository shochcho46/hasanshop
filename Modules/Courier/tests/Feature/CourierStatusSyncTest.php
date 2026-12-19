<?php

namespace Modules\Courier\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Enums\StatusLogSource;
use Modules\Courier\Jobs\SyncCourierStatusJob;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Models\CourierStatusLog;
use Modules\Courier\Services\ShipmentService;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Tests\TestCase;

class CourierStatusSyncTest extends TestCase
{
    use CourierTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureSteadfast();
    }

    private function bookedShipment(OrderStatus $orderStatus = OrderStatus::Shipped, ?string $courierStatus = 'in_review', ?int $minutesAgo = 40): CourierShipment
    {
        $order = Order::factory()->status($orderStatus)->create();
        $shipment = CourierShipment::factory()->forOrder($order)->booked($courierStatus)->create();

        if ($minutesAgo !== null) {
            CourierShipment::query()->whereKey($shipment->id)->update([
                'updated_at' => now()->subMinutes($minutesAgo),
                'last_synced_at' => now()->subMinutes($minutesAgo),
            ]);
        }

        return $shipment->fresh();
    }

    private function fakeStatus(string $status): void
    {
        Http::fake([self::BASE.'/status_by_cid/*' => Http::response(['status' => 200, 'delivery_status' => $status])]);
    }

    public function test_sync_job_maps_delivered_to_the_order(): void
    {
        $shipment = $this->bookedShipment();
        $this->fakeStatus('delivered');

        SyncCourierStatusJob::dispatchSync($shipment->id);

        $this->assertSame(OrderStatus::Delivered, $shipment->order->fresh()->status);
        $this->assertSame('delivered', $shipment->fresh()->courier_status);
        $this->assertNotNull($shipment->fresh()->last_synced_at);
        $log = CourierStatusLog::sole();
        $this->assertSame(StatusLogSource::Api, $log->source);
        $this->assertSame('delivered', $log->status);
        Http::assertSent(fn ($r) => $r->url() === self::BASE.'/status_by_cid/'.$shipment->consignment_id && $r->method() === 'GET');
    }

    public function test_sync_job_maps_cancelled_without_cancelling_the_order(): void
    {
        $shipment = $this->bookedShipment();
        $this->fakeStatus('cancelled');

        SyncCourierStatusJob::dispatchSync($shipment->id);

        $this->assertSame(OrderStatus::Shipped, $shipment->order->fresh()->status);
        $this->assertSame(ShipmentStatus::Cancelled, $shipment->fresh()->status);
    }

    public function test_sync_job_stores_informational_statuses_only(): void
    {
        $shipment = $this->bookedShipment(OrderStatus::Confirmed, 'in_review');
        $this->fakeStatus('pending');

        SyncCourierStatusJob::dispatchSync($shipment->id);

        $this->assertSame('pending', $shipment->fresh()->courier_status);
        $this->assertSame(OrderStatus::Confirmed, $shipment->order->fresh()->status);
    }

    public function test_sync_api_failure_is_logged_and_does_not_throw(): void
    {
        $shipment = $this->bookedShipment();
        Http::fake([self::BASE.'/*' => Http::response(['message' => 'Unauthenticated'], 401)]);

        $result = app(ShipmentService::class)->syncStatus($shipment);

        $this->assertFalse($result->successful);
        $this->assertStringContainsString('credentials', $result->error);
        $this->assertSame('in_review', $shipment->fresh()->courier_status);
        $this->assertStringContainsString('Status check failed', CourierStatusLog::sole()->message);
    }

    public function test_command_queues_only_due_shipments(): void
    {
        Queue::fake();
        $due = $this->bookedShipment();
        $neverSynced = $this->bookedShipment(minutesAgo: null);
        CourierShipment::query()->whereKey($neverSynced->id)->update(['updated_at' => now()->subHour(), 'last_synced_at' => null]);
        $recent = $this->bookedShipment(minutesAgo: 10);
        $final = $this->bookedShipment(courierStatus: 'delivered');
        $failedOrder = Order::factory()->status(OrderStatus::Confirmed)->create();
        $failed = CourierShipment::factory()->forOrder($failedOrder)->create(); // failed, no consignment
        CourierShipment::query()->whereKey($failed->id)->update(['updated_at' => now()->subHour()]);

        $this->artisan('courier:sync')->assertSuccessful();

        Queue::assertPushed(SyncCourierStatusJob::class, 2);
        Queue::assertPushed(SyncCourierStatusJob::class, fn ($job) => $job->shipmentId === $due->id);
        Queue::assertPushed(SyncCourierStatusJob::class, fn ($job) => $job->shipmentId === $neverSynced->id);
        Queue::assertNotPushed(SyncCourierStatusJob::class, fn ($job) => in_array($job->shipmentId, [$recent->id, $final->id, $failed->id], true));
    }

    public function test_command_runs_synchronously_with_now_option(): void
    {
        $shipment = $this->bookedShipment();
        $this->fakeStatus('delivered');

        $this->artisan('courier:sync', ['--now' => true])->assertSuccessful();

        $this->assertSame(OrderStatus::Delivered, $shipment->order->fresh()->status);
    }

    public function test_command_does_nothing_when_not_configured(): void
    {
        Queue::fake();
        $this->configureSteadfast(enabled: false);
        $this->bookedShipment();

        $this->artisan('courier:sync')->assertSuccessful();

        Queue::assertNothingPushed();
    }

    public function test_courier_sync_is_scheduled_every_thirty_minutes(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'courier:sync'));

        $this->assertCount(1, $events);
        $this->assertSame('*/30 * * * *', $events->first()->expression);
    }
}
