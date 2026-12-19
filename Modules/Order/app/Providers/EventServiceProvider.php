<?php

namespace Modules\Order\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Order\Listeners\SendOrderPlacedNotifications;
use Modules\Order\Listeners\SendOrderStatusSms;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Laravel discovers listeners only in the application's own event service provider, so the
     * module's listeners are listed here.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        OrderPlaced::class => [SendOrderPlacedNotifications::class],
        OrderStatusChanged::class => [SendOrderStatusSms::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     */
    protected function configureEmailVerification(): void {}
}
