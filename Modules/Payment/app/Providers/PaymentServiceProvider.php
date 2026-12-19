<?php

namespace Modules\Payment\Providers;

use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Payment\Services\PaymentGatewayManager;
use Modules\Payment\Services\PaymentService;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PaymentServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Payment';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'payment';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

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

        $this->app->scoped(PaymentGatewayManager::class);
        $this->app->scoped(PaymentService::class);

        // Replaces the Order module's settings-only default (bound there with bindIf).
        $this->app->bind(PaymentMethodResolver::class, fn ($app) => $app->make(PaymentGatewayManager::class));
    }
}
