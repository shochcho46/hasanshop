<?php

namespace Modules\Order\Listeners;

use App\Jobs\SendSmsJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Traits\Localizable;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Notifications\NewOrderAdminNotification;
use Modules\Order\Support\OrderLocale;
use Throwable;

/**
 * Customer confirmation SMS (notification.order_confirmation_sms) and the admin e-mail
 * (notification.admin_new_order_email + admin_notify_email). Both are queued and fail-safe: an error is
 * logged and never breaks checkout.
 *
 * Bangla i18n: the SMS is written in the customer's saved language (guests: the shop's default language);
 * the admin e-mail uses the shop's default language.
 */
class SendOrderPlacedNotifications
{
    use Localizable;

    public function handle(OrderPlaced $event): void
    {
        $order = $event->order;

        try {
            if ((bool) setting('notification.order_confirmation_sms', false)) {
                $text = $this->withLocale(OrderLocale::forCustomer($order), fn () => __('order::notifications.sms_placed', [
                    'store' => (string) setting('general.store_name', config('app.name')),
                    'number' => $order->order_number,
                    'total' => money($order->grand_total),
                    'url' => $order->trackingUrl(),
                ]));

                SendSmsJob::dispatch($order->customer_phone, $text);
            }
        } catch (Throwable $e) {
            Log::warning('Order confirmation SMS could not be queued.', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }

        try {
            $email = setting('notification.admin_notify_email');
            if ((bool) setting('notification.admin_new_order_email', false) && filled($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                Notification::route('mail', $email)->notify((new NewOrderAdminNotification($order))->locale(OrderLocale::shopDefault()));
            }
        } catch (Throwable $e) {
            Log::warning('New order e-mail could not be sent.', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }
    }
}
