<?php

namespace Modules\Courier\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Courier';

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            $this->app->booted(fn () => $this->map());
        }
    }

    public function map(): void
    {
        $this->mapWebhookRoutes();
        $this->mapWebRoutes();
    }

    /** Admin pages (session, CSRF). */
    protected function mapWebRoutes(): void
    {
        Route::middleware('web')->group(module_path($this->name, '/routes/web.php'));
    }

    /** webhooks/* (CLAUDE.md §3): the api group, so no session and no CSRF. */
    protected function mapWebhookRoutes(): void
    {
        Route::middleware('api')->group(module_path($this->name, '/routes/webhooks.php'));
    }
}
