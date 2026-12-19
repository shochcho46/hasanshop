<?php

namespace Modules\Order\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Cart\Contracts\DeliveryQuoter;
use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Models\Order;
use Modules\Order\Policies\OrderPolicy;
use Modules\Order\Services\CheckoutService;
use Modules\Order\Services\DeliveryFeeService;
use Modules\Order\Services\OrderNumberGenerator;
use Modules\Order\Services\OrderService;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\EloquentClaimableOrders;
use Modules\Order\Support\NoShipmentTracking;
use Modules\Order\Support\SettingsPaymentMethodResolver;
use Modules\User\Contracts\ClaimableOrders;
use Nwidart\Modules\Support\ModuleServiceProvider;

class OrderServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Order';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'order';

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->scoped(DeliveryFeeService::class);
        $this->app->scoped(OrderService::class);
        $this->app->scoped(OrderStateMachine::class);
        $this->app->scoped(CheckoutService::class);
        $this->app->singleton(OrderNumberGenerator::class);

        // The cart's estimate uses the same rules as checkout (Cart binds its fallback with bindIf).
        $this->app->bind(DeliveryQuoter::class, DeliveryFeeService::class);

        // Real guest-order claiming (User binds a null implementation with bindIf).
        $this->app->bind(ClaimableOrders::class, EloquentClaimableOrders::class);

        // Defaults; the Payment (06) and Courier (07) modules bind their own implementations.
        $this->app->bindIf(PaymentMethodResolver::class, SettingsPaymentMethodResolver::class);
        $this->app->bindIf(ShipmentTrackingProvider::class, NoShipmentTracking::class);
    }

    public function boot(): void
    {
        parent::boot();

        Gate::policy(Order::class, OrderPolicy::class);

        // Checkout submissions and the public tracking lookup: 10 per minute per IP.
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by('checkout|'.$request->ip()));
        RateLimiter::for('order-tracking', fn (Request $request) => Limit::perMinute(10)->by('order-tracking|'.$request->ip()));
    }
}
