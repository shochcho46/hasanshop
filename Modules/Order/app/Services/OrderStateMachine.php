<?php

namespace Modules\Order\Services;

use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Order\Exceptions\InvalidOrderTransition;
use Modules\Order\Models\Order;
use Modules\Order\Support\Actor;
use Modules\Product\Enums\InventoryMovementType;

/**
 * The only place an order's status changes (CLAUDE.md §7).
 *
 * Inside one transaction with the order row locked: validate the transition, set the status timestamp,
 * run side effects, and write the order_status_histories row. OrderStatusChanged is dispatched after
 * commit.
 *
 * Context keys:
 * - delivery_fee (confirm only): Money|string|int new fee; grand_total is recomputed and old/new are
 *   recorded in the history meta. fee_reason (optional) is stored with it.
 * - restock (return only): true restocks the items once (return_restock).
 */
class OrderStateMachine
{
    public function __construct(private readonly OrderService $orders) {}

    /**
     * @param  array{delivery_fee?: Money|string|int|null, fee_reason?: ?string, restock?: bool}  $context
     *
     * @throws InvalidOrderTransition
     */
    public function transition(Order $order, OrderStatus $to, Actor $actor, ?string $note = null, array $context = []): Order
    {
        $event = DB::transaction(function () use ($order, $to, $actor, $note, $context) {
            $locked = $this->orders->lock($order);
            $from = $locked->status;

            if (! $from->canTransitionTo($to)) {
                throw InvalidOrderTransition::between($from, $to);
            }

            $meta = [];

            if (array_key_exists('delivery_fee', $context) && $context['delivery_fee'] !== null && $context['delivery_fee'] !== '') {
                if ($to !== OrderStatus::Confirmed) {
                    throw new InvalidArgumentException(__('order::admin.fee_override_confirm_only'));
                }

                $fee = Money::of($context['delivery_fee']);
                if (! $fee->equals($locked->delivery_fee)) {
                    $meta = $this->orders->applyDeliveryFee($locked, $fee);
                    $meta['fee_reason'] = $context['fee_reason'] ?? null;
                }
            }

            $locked->status = $to;
            if ($column = $to->timestampColumn()) {
                $locked->{$column} = now();
            }

            if ($to === OrderStatus::Cancelled && $locked->payment_status === PaymentStatus::Pending) {
                // An online payment that never completed cannot complete for a cancelled order.
                $locked->payment_status = PaymentStatus::Failed;
            }

            $locked->save();

            if ($to === OrderStatus::Cancelled) {
                $meta['stock_restored'] = $this->orders->restoreStock($locked, InventoryMovementType::CancelRestore, $actor);
            }

            if ($to === OrderStatus::Returned && ($context['restock'] ?? false) === true) {
                $meta['restocked'] = $this->orders->restoreStock($locked, InventoryMovementType::ReturnRestock, $actor);
            }

            $this->orders->recordHistory($locked, $from, $to, $actor, $note, $meta);

            return new OrderStatusChanged($locked, $from, $to, $actor->type, $actor->id, $note, $meta);
        });

        $order->refresh();
        event($event);

        return $order;
    }

    public function canTransition(Order $order, OrderStatus $to): bool
    {
        return $order->status->canTransitionTo($to);
    }
}
