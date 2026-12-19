<?php

namespace Modules\Courier\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Modules\Courier\Console\SyncCourierStatusesCommand;
use Modules\Courier\Contracts\Capabilities\FraudCheck;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\CourierAccountService;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Services\ShipmentService;
use Modules\Courier\Services\StatusMapper;
use Modules\Courier\Steadfast\SteadfastProvider;
use Modules\Courier\Support\CourierShipmentTracking;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Models\Order;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CourierServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Courier';

    protected string $nameLower = 'courier';

    /** @var string[] */
    protected array $commands = [
        SyncCourierStatusesCommand::class,
    ];

    /** @var string[] */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(SteadfastProvider::class, fn () => new SteadfastProvider);
        $this->app->scoped(CourierManager::class);
        $this->app->scoped(StatusMapper::class);
        $this->app->scoped(ShipmentService::class);
        $this->app->scoped(CourierAccountService::class);

        // The public tracking page / API show the courier block (Order binds a null default with bindIf).
        $this->app->bind(ShipmentTrackingProvider::class, CourierShipmentTracking::class);
    }

    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('courier-webhook', fn (Request $request) => Limit::perMinute(120)->by('courier-webhook|'.$request->ip()));

        // Data for the order page panel (phase 08 includes courier::admin.partials.order-panel with $order).
        View::composer('courier::admin.partials.order-panel', function ($view) {
            $order = $view->getData()['order'] ?? null;
            $couriers = $this->app->make(CourierManager::class);
            $provider = $couriers->provider();

            $view->with([
                'courierShipment' => $order instanceof Order
                    ? CourierShipment::query()->where('order_id', $order->id)->where('provider', $provider->id())->with(['account', 'logs' => fn ($q) => $q->limit(5)])->first()
                    : null,
                'courierAccounts' => $couriers->accountsAvailable()
                    ? CourierAccount::query()->active()->orderByDesc('is_default')->orderBy('name')->get()
                    : collect(),
                'courierCanFraudCheck' => $provider instanceof FraudCheck && $provider->isConfigured(),
                'courierProvider' => $provider,
                'courierReady' => $couriers->isReady(),
                'courierOutstanding' => $order instanceof Order ? $this->app->make(ShipmentService::class)->outstanding($order)->toDecimal() : '0.00',
            ]);
        });
    }

    /** Every 30 minutes: poll booked shipments that are not final (see courier:sync). */
    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('courier:sync')->everyThirtyMinutes()->withoutOverlapping()->onOneServer();
    }
}
