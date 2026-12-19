<?php

namespace Modules\Cart\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\Cart\Console\PruneCartsCommand;
use Modules\Cart\Contracts\DeliveryQuoter;
use Modules\Cart\Services\CartService;
use Modules\Cart\Support\SettingsDeliveryQuoter;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CartServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Cart';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'cart';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        PruneCartsCommand::class,
    ];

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

        $this->app->scoped(CartService::class);

        // Fallback only: the Order module binds DeliveryQuoter to its DeliveryFeeService-backed quoter.
        $this->app->bindIf(DeliveryQuoter::class, SettingsDeliveryQuoter::class);
    }

    /**
     * Daily clean-up of abandoned guest carts.
     */
    protected function configureSchedules(Schedule $schedule): void
    {
        $schedule->command('cart:prune')->dailyAt('03:30')->withoutOverlapping();
    }
}
