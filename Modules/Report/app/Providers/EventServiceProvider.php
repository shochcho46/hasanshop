<?php

namespace Modules\Report\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Payment\Events\PaymentRecorded;
use Modules\Payment\Events\PaymentRefunded;
use Modules\Report\Listeners\FlushReportCache;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Laravel discovers listeners only in the application's own event service provider, so the
     * module's listeners are listed here.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        OrderPlaced::class => [FlushReportCache::class],
        OrderStatusChanged::class => [FlushReportCache::class],
        PaymentRecorded::class => [FlushReportCache::class],
        PaymentRefunded::class => [FlushReportCache::class],
    ];

    protected function configureEmailVerification(): void {}
}
