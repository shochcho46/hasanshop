<?php

namespace Modules\Courier\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Enums\StatusLogSource;
use Modules\Courier\Events\ShipmentStatusUpdated;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Models\CourierStatusLog;
use Modules\Courier\Tests\Support\CourierTestHelpers;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class SteadfastWebhookTest extends TestCase
{
    use CourierTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->configureSteadfast();
    }

    private function shipmentFor(OrderStatus $status, string $courierStatus = 'in_review'): CourierShipment
    {
        $order = Order::factory()->status($status)->create();

        return CourierShipment::factory()->forOrder($order)->booked($courierStatus)->create();
    }

    private function hook(array $payload, ?string $token = self::WEBHOOK_TOKEN): TestResponse
    {
        $headers = $token !== null ? ['Authorization' => 'Bearer '.$token] : [];

        return $this->postJson(route('webhooks.steadfast'), $payload, $headers);
    }

    private function deliveryPayload(CourierShipment $shipment, string $status): array
    {
        return [
            'notification_type' => 'delivery_status',
            'consignment_id' => (int) $shipment->consignment_id,
            'invoice' => $shipment->invoice,
            'cod_amount' => 1080.00,
            'status' => $status,
            'delivery_charge' => 100.00,
            'tracking_message' => 'Your package has been delivered successfully.',
            'updated_at' => '2026-12-17 12:45:30',
        ];
    }

    public function test_a_bad_token_returns_401(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook($this->deliveryPayload($shipment, 'delivered'), 'wrong-token-xxxxxxxxxxxx')->assertStatus(401);
        $this->hook($this->deliveryPayload($shipment, 'delivered'), null)->assertStatus(401);

        $this->assertSame(OrderStatus::Shipped, $shipment->order->fresh()->status);
        $this->assertSame(0, CourierStatusLog::count());
    }

    public function test_401_when_no_webhook_token_is_configured(): void
    {
        app(SettingService::class)->forget('courier.webhook_token');
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook($this->deliveryPayload($shipment, 'delivered'), '')->assertStatus(401);
        $this->hook($this->deliveryPayload($shipment, 'delivered'))->assertStatus(401);
    }

    public function test_delivered_moves_a_shipped_order_to_delivered_and_writes_history(): void
    {
        Event::fake([ShipmentStatusUpdated::class]);
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook($this->deliveryPayload($shipment, 'delivered'))
            ->assertOk()
            ->assertExactJson(['status' => 'success', 'message' => 'Webhook received successfully.']);

        $order = $shipment->order->fresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status); // delivered does not imply paid

        $history = $order->histories()->get()->last();
        $this->assertSame('shipped', $history->from_status instanceof \BackedEnum ? $history->from_status->value : $history->from_status);
        $this->assertSame('delivered', $history->to_status instanceof \BackedEnum ? $history->to_status->value : $history->to_status);
        $this->assertSame('system', $history->changed_by_type);
        $this->assertSame('Steadfast: delivered', $history->note);

        $shipment->refresh();
        $this->assertSame('delivered', $shipment->courier_status);
        $this->assertNotNull($shipment->delivered_at);
        $log = CourierStatusLog::sole();
        $this->assertSame(StatusLogSource::Webhook, $log->source);
        $this->assertSame('delivered', $log->status);
        Event::assertDispatched(ShipmentStatusUpdated::class, fn ($e) => $e->status === 'delivered' && $e->previousStatus === 'in_review');

        // A repeated webhook is harmless.
        $this->hook($this->deliveryPayload($shipment, 'delivered'))->assertOk();
        $this->assertSame(1, $order->histories()->where('to_status', 'delivered')->count());
    }

    public function test_delivered_on_a_confirmed_order_goes_through_shipped(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Confirmed);

        $this->hook($this->deliveryPayload($shipment, 'partial_delivered'))->assertOk();

        $order = $shipment->order->fresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->shipped_at);
        $notes = $order->histories()->pluck('note')->all();
        $this->assertContains('Steadfast: picked up', $notes);
        $this->assertContains('Steadfast: partially delivered', $notes);
    }

    public function test_cancelled_does_not_cancel_the_order(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook($this->deliveryPayload($shipment, 'cancelled'))->assertOk();

        $this->assertSame(OrderStatus::Shipped, $shipment->order->fresh()->status);
        $this->assertNull($shipment->order->fresh()->cancelled_at);
        $shipment->refresh();
        $this->assertSame(ShipmentStatus::Cancelled, $shipment->status);
        $this->assertSame('cancelled', $shipment->courier_status);
    }

    public function test_informational_and_unknown_statuses_are_stored_only(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook($this->deliveryPayload($shipment, 'hold'))->assertOk();
        $this->assertSame('hold', $shipment->fresh()->courier_status);

        $this->hook($this->deliveryPayload($shipment, 'Some New Status'))->assertOk();
        $this->assertSame('some_new_status', $shipment->fresh()->courier_status);
        $this->assertSame('Some New Status', $shipment->fresh()->courierStatusLabel());

        $this->assertSame(OrderStatus::Shipped, $shipment->order->fresh()->status);
        $this->assertSame(2, CourierStatusLog::count());
    }

    public function test_tracking_updates_are_logged_without_changing_status(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook([
            'notification_type' => 'tracking_update',
            'consignment_id' => $shipment->consignment_id,
            'invoice' => $shipment->invoice,
            'tracking_message' => 'Package arrived at the sorting hub.',
            'updated_at' => '2026-12-17 12:45:30',
        ])->assertOk();

        $log = CourierStatusLog::sole();
        $this->assertSame('Package arrived at the sorting hub.', $log->message);
        $this->assertSame('in_review', $shipment->fresh()->courier_status);
    }

    public function test_the_shipment_is_found_by_invoice_too(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook(['invoice' => $shipment->invoice, 'status' => 'delivered', 'notification_type' => 'delivery_status'])->assertOk();

        $this->assertSame(OrderStatus::Delivered, $shipment->order->fresh()->status);
    }

    public function test_unknown_consignments_and_empty_payloads(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        // Steadfast's own sample / a parcel booked outside this store: acknowledged, nothing changes.
        $this->hook([
            'notification_type' => 'delivery_status',
            'consignment_id' => 12345,
            'invoice' => 'INV-67890',
            'cod_amount' => 1500.0,
            'status' => 'delivered',
            'delivery_charge' => 100.0,
            'tracking_message' => 'Your package has been delivered successfully.',
            'updated_at' => '2025-03-02 12:45:30',
        ])->assertOk()->assertJson(['status' => 'success']);

        $this->assertSame(OrderStatus::Shipped, $shipment->order->fresh()->status);
        $this->assertSame(0, CourierStatusLog::count());

        $this->hook(['status' => 'delivered'])->assertStatus(422);
    }

    public function test_a_form_encoded_payload_is_accepted(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->post(route('webhooks.steadfast'), $this->deliveryPayload($shipment, 'delivered'), [
            'Authorization' => 'Bearer '.self::WEBHOOK_TOKEN,
            'Accept' => 'application/json',
        ])->assertOk()->assertExactJson(['status' => 'success', 'message' => 'Webhook received successfully.']);

        $this->assertSame(OrderStatus::Delivered, $shipment->order->fresh()->status);
    }

    public function test_the_webhook_secret_is_not_stored_in_the_log(): void
    {
        $shipment = $this->shipmentFor(OrderStatus::Shipped);

        $this->hook($this->deliveryPayload($shipment, 'hold') + ['token' => self::WEBHOOK_TOKEN])->assertOk();

        $this->assertStringNotContainsString(self::WEBHOOK_TOKEN, json_encode(CourierStatusLog::sole()->payload));
    }
}
