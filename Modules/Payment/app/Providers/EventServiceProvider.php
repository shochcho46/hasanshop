<?php

namespace Modules\Payment\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Payment\Listeners\CreatePendingOnlinePayment;
use Modules\Payment\Listeners\FailPendingPaymentsOnCancel;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Laravel discovers listeners only in the application's own event service provider, so the
     * module's listeners are listed here.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        OrderPlaced::class => [CreatePendingOnlinePayment::class],
        OrderStatusChanged::class => [FailPendingPaymentsOnCancel::class],
    ];

    protected function configureEmailVerification(): void {}
}
