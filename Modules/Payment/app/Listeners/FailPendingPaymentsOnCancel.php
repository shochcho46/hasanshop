<?php

namespace Modules\Payment\Listeners;

use Modules\Order\Enums\OrderStatus;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Payment\Services\PaymentService;

/** A cancelled order's pending (online) payments can never complete: mark them failed. */
class FailPendingPaymentsOnCancel
{
    public function __construct(private readonly PaymentService $payments) {}

    public function handle(OrderStatusChanged $event): void
    {
        if ($event->to === OrderStatus::Cancelled) {
            $this->payments->failPendingPayments($event->order, 'Order cancelled.');
        }
    }
}
