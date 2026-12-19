<?php

namespace Modules\Payment\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class RouteServiceProvider extends ServiceProvider
{
    protected string $name = 'Payment';

    public function boot(): void
    {
        if (! $this->app->routesAreCached()) {
            $this->app->booted(fn () => $this->map());
        }
    }

    public function map(): void
    {
        $this->mapGatewayCallbackRoutes();
        $this->mapWebhookRoutes();
        $this->mapWebRoutes();
    }

    /** Customer payment pages and the admin payments pages (session + CSRF). */
    protected function mapWebRoutes(): void
    {
        Route::middleware('web')->group(module_path($this->name, '/routes/web.php'));
    }

    /**
     * Browser POSTs from the gateway (success / fail / cancel). They are registered OUTSIDE the "web"
     * group on purpose:
     * - no CSRF check (the gateway cannot send our token; this is the same effect as listing them in
     *   validateCsrfTokens(except: [...]) without editing bootstrap/app.php);
     * - no session: a cross-site POST arrives without the SameSite=Lax session cookie, and starting a
     *   session here would overwrite the customer's cookie (logging them out and losing the cart).
     *   The handlers verify server-side and answer with a 303 redirect to a normal GET page.
     */
    protected function mapGatewayCallbackRoutes(): void
    {
        Route::group([], module_path($this->name, '/routes/callbacks.php'));
    }

    /** Server-to-server notifications (stateless "api" group, JSON responses). */
    protected function mapWebhookRoutes(): void
    {
        Route::middleware('api')->prefix('webhooks')->name('webhooks.')->group(module_path($this->name, '/routes/webhooks.php'));
    }
}
