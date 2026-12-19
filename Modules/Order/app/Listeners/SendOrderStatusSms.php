<?php

namespace Modules\Order\Listeners;

use App\Jobs\SendSmsJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Traits\Localizable;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Order\Support\OrderLocale;
use Throwable;

/**
 * Status SMS to the customer (notification.order_status_sms). Queued and fail-safe.
 * Bangla i18n: written in the customer's saved language (guests: the shop's default language).
 */
class SendOrderStatusSms
{
    use Localizable;

    public function handle(OrderStatusChanged $event): void
    {
        if (! (bool) setting('notification.order_status_sms', false)) {
            return;
        }

        $order = $event->order;

        try {
            $key = match ($event->to) {
                OrderStatus::Confirmed => 'sms_confirmed',
                OrderStatus::Shipped => 'sms_shipped',
                OrderStatus::Delivered => 'sms_delivered',
                OrderStatus::Cancelled => 'sms_cancelled',
                OrderStatus::Returned => 'sms_returned',
                OrderStatus::Pending => null,
            };

            if ($key !== null) {
                $text = $this->withLocale(OrderLocale::forCustomer($order), fn () => __('order::notifications.'.$key, [
                    'store' => (string) setting('general.store_name', config('app.name')),
                    'number' => $order->order_number,
                    'total' => money($order->grand_total),
                    'url' => $order->trackingUrl(),
                ]));

                SendSmsJob::dispatch($order->customer_phone, $text);
            }
        } catch (Throwable $e) {
            Log::warning('Order status SMS could not be queued.', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }
}
