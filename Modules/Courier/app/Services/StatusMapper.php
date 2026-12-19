<?php

namespace Modules\Courier\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Enums\StatusLogSource;
use Modules\Courier\Events\ShipmentStatusUpdated;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Models\CourierStatusLog;
use Modules\Courier\Support\CourierStatus;
use Modules\Courier\Support\Redactor;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\InvalidOrderTransition;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;

/**
 * Applies a courier delivery status to a shipment and, carefully, to its order (CLAUDE.md §7):
 *
 * - delivered / partial_delivered → the order moves to delivered (via shipped when it is still
 *   confirmed), actor "system", note "Steadfast: delivered". Delivered does not mark it paid.
 * - exceptional (lost / damaged) → stored, logged as a warning and shown on the order panel; no change.
 * - cancelled → the shipment is cancelled and the admin is alerted on the order panel; the ORDER IS
 *   NOT cancelled automatically.
 * - anything else (in_review, pending, hold, approval states, unknown values) → stored and logged only.
 *
 * Every call writes a courier_status_logs row.
 */
class StatusMapper
{
    public function __construct(private readonly OrderStateMachine $stateMachine) {}

    /** @param  array<string, mixed>|null  $payload  redacted before storing */
    public function apply(CourierShipment $shipment, ?string $status, StatusLogSource $source, ?string $message = null, ?array $payload = null): CourierShipment
    {
        $status = CourierStatus::normalize($status);

        [$fresh, $previous, $cancelledNow] = DB::transaction(function () use ($shipment, $status, $source, $message, $payload) {
            /** @var CourierShipment $locked */
            $locked = CourierShipment::query()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail();
            $previous = $locked->courier_status;
            $cancelledNow = false;

            if ($status !== null) {
                $locked->courier_status = $status;
            }

            $locked->last_synced_at = now();

            if (CourierStatus::isDelivered($status) && $locked->delivered_at === null) {
                $locked->delivered_at = now();
            }

            if ($status === CourierStatus::CANCELLED && $locked->status !== ShipmentStatus::Cancelled) {
                $locked->status = ShipmentStatus::Cancelled;
                $cancelledNow = true;
            }

            $locked->save();

            $this->log($locked, $status, $source, $message, $payload);

            return [$locked, $previous, $cancelledNow];
        });

        if ($status !== null && $status !== $previous) {
            event(new ShipmentStatusUpdated($fresh, $previous, $status, $source));
        }

        if (CourierStatus::isDelivered($status)) {
            $this->deliverOrder($fresh, $status);
        }

        if ($status === CourierStatus::EXCEPTIONAL && $previous !== CourierStatus::EXCEPTIONAL) {
            // Lost / damaged: shown on the order's courier panel; nothing changes automatically.
            Log::warning('Courier reported an exceptional parcel (lost, damaged or off the normal path).', [
                'shipment_id' => $fresh->id,
                'order_id' => $fresh->order_id,
                'consignment_id' => $fresh->consignment_id,
            ]);
        }

        if ($cancelledNow) {
            // Shown as an alert on the order's courier panel; the order itself is left to the admin.
            Log::warning('Courier cancelled a consignment; the order was not changed.', [
                'shipment_id' => $fresh->id,
                'order_id' => $fresh->order_id,
                'consignment_id' => $fresh->consignment_id,
            ]);
        }

        return $fresh->refresh();
    }

    /** Append a status log row (payload redacted). */
    public function log(CourierShipment $shipment, ?string $status, StatusLogSource $source, ?string $message = null, ?array $payload = null): CourierStatusLog
    {
        return CourierStatusLog::query()->create([
            'shipment_id' => $shipment->id,
            'status' => CourierStatus::normalize($status),
            'message' => $message !== null ? Str::limit($message, 1000) : null,
            'payload' => $payload !== null ? Redactor::redact($payload) : null,
            'source' => $source,
            'created_at' => now(),
        ]);
    }

    private function deliverOrder(CourierShipment $shipment, string $status): void
    {
        /** @var Order|null $order */
        $order = Order::query()->find($shipment->order_id);

        if ($order === null) {
            return;
        }

        $label = $status === CourierStatus::PARTIAL_DELIVERED ? 'partially delivered' : 'delivered';

        try {
            if ($order->status === OrderStatus::Confirmed) {
                $order = $this->stateMachine->transition($order, OrderStatus::Shipped, Actor::system(), 'Steadfast: picked up');
            }

            if ($order->status === OrderStatus::Shipped) {
                $this->stateMachine->transition($order, OrderStatus::Delivered, Actor::system(), "Steadfast: {$label}");
            }
        } catch (InvalidOrderTransition $e) {
            // Another request moved the order in the meantime; the courier status is still stored.
            Log::info('Courier delivery status could not move the order.', ['order_id' => $order->id, 'reason' => $e->getMessage()]);
        }
    }
}
