<?php

namespace Modules\Order\Tests\Feature;

use App\Jobs\SendSmsJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Notifications\NewOrderAdminNotification;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\TestCase;

class OrderNotificationsTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_nothing_is_sent_when_notifications_are_off(): void
    {
        Queue::fake();
        Notification::fake();

        $order = $this->placeOrder([[$this->product(), 1]]);
        app(OrderStateMachine::class)->transition($order, OrderStatus::Confirmed, Actor::system());

        Queue::assertNotPushed(SendSmsJob::class);
        Notification::assertNothingSent();
    }

    public function test_confirmation_and_status_sms_are_queued_and_admin_is_emailed(): void
    {
        Queue::fake();
        Notification::fake();
        $this->setting('notification', 'order_confirmation_sms', true);
        $this->setting('notification', 'order_status_sms', true);
        $this->setting('notification', 'admin_new_order_email', true);
        $this->setting('notification', 'admin_notify_email', 'owner@example.com');

        $order = $this->placeOrder([[$this->product(), 1]]);

        Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => $job->mobile === '01712345678'
            && str_contains($job->message, $order->order_number)
            && str_contains($job->message, $order->trackingUrl()));
        Notification::assertSentOnDemand(NewOrderAdminNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'owner@example.com');

        app(OrderStateMachine::class)->transition($order, OrderStatus::Confirmed, Actor::system());
        Queue::assertPushed(SendSmsJob::class, fn (SendSmsJob $job) => str_contains($job->message, 'is confirmed'));
        Queue::assertPushed(SendSmsJob::class, 2);
    }

    public function test_a_failing_notification_never_breaks_checkout(): void
    {
        Queue::fake();
        $this->setting('notification', 'admin_new_order_email', true);
        $this->setting('notification', 'admin_notify_email', 'not-an-email');
        Notification::shouldReceive('route')->never();

        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->assertNotNull($order->id);
    }
}
