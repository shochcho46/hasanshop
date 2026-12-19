<?php

namespace Modules\Order\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;
use Modules\Order\Models\Order;

/** Queued e-mail to the shop owner about a new order (setting notification.admin_new_order_email). */
class NewOrderAdminNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('items');
        $store = (string) setting('general.store_name', config('app.name'));

        // Bangla i18n: rendered in the notification's locale (the shop's default language, set by the listener).
        $mail = (new MailMessage)
            ->subject(__('order::notifications.mail_subject', ['number' => $order->order_number, 'total' => money($order->grand_total)]))
            ->greeting(__('order::notifications.mail_greeting', ['store' => $store]))
            ->line(__('order::notifications.mail_placed_by', ['number' => $order->order_number, 'name' => $order->customer_name, 'phone' => $order->customer_phone]))
            ->line(__('order::notifications.mail_payment', ['method' => $order->paymentMethodLabel(), 'total' => money($order->grand_total), 'fee' => money($order->delivery_fee)]));

        foreach ($order->items as $item) {
            $mail->line(__('order::notifications.mail_line', ['name' => $item->product_name, 'qty' => bn_digits($item->quantity), 'total' => money($item->line_total)]));
        }

        if (Route::has('admin.orders.show')) {
            $mail->action(__('order::notifications.mail_action'), route('admin.orders.show', $order));
        }

        return $mail;
    }
}
