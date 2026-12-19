<?php

namespace Modules\Payment\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Events\OrderPlaced;
use Modules\Payment\Services\PaymentService;
use Throwable;

/**
 * An online order gets its pending payment row as soon as it is placed. COD orders have no payment
 * row until an admin records a collection (one row per collection).
 */
class CreatePendingOnlinePayment
{
    public function __construct(private readonly PaymentService $payments) {}

    public function handle(OrderPlaced $event): void
    {
        if ($event->order->payment_method !== PaymentMethod::Online->value) {
            return;
        }

        try {
            $this->payments->ensurePendingPayment($event->order);
        } catch (Throwable $e) {
            // initiate() creates it on first use anyway; never break the checkout response.
            Log::warning('Could not create the pending payment row', ['order' => $event->order->order_number, 'error' => $e->getMessage()]);
        }
    }
}
