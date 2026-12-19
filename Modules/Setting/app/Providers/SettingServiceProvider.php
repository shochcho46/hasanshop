<?php

namespace Modules\Setting\Providers;

use Illuminate\Routing\Router;
use Modules\Setting\Http\Middleware\StorefrontOpen;
use Modules\Setting\Services\SettingService;
use Nwidart\Modules\Support\ModuleServiceProvider;
use Throwable;

class SettingServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Setting';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'setting';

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

        // One instance per request / queued job (a singleton that is reset between
        // Octane requests and queue jobs, so long-running workers never read stale settings).
        $this->app->scoped(SettingService::class);
    }

    public function boot(): void
    {
        parent::boot();

        $this->app->make(Router::class)->aliasMiddleware('storefront.open', StorefrontOpen::class);

        $this->applyTimezone();
    }

    /**
     * Apply general.timezone at boot. Safe before the settings table exists.
     */
    public function applyTimezone(): void
    {
        try {
            $timezone = $this->app->make(SettingService::class)->get('general.timezone');

            if (is_string($timezone) && $timezone !== '' && in_array($timezone, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }
        } catch (Throwable) {
            // Database or cache not available yet: keep config('app.timezone').
        }
    }
}
