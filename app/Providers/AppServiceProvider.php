<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // SuperAdmin (admin guard) bypasses every ability. Customers (App\Models\User) have no roles.
        Gate::before(function ($user, $ability) {
            return method_exists($user, 'hasRole') && $user->hasRole('SuperAdmin') ? true : null;
        });

        // Surface N+1 queries in development and tests; never throw in production.
        Model::preventLazyLoading(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    protected function configureRateLimiting(): void
    {
        // Public / customer API: 60 requests per minute per user or IP.
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->getAuthIdentifier() ?: $request->ip());
        });

        // OTP send / verify endpoints: 5 per minute per IP and route.
        RateLimiter::for('otp', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip().'|'.($request->route()?->getName() ?? $request->path()));
        });

        // Login attempts: 10 per minute per IP + identifier.
        RateLimiter::for('login', function (Request $request) {
            $identifier = $request->input('email_or_phone')
                ?? $request->input('login_id')
                ?? $request->input('login')
                ?? $request->input('phone')
                ?? $request->input('email')
                ?? '';

            return Limit::perMinute(10)->by($request->ip().'|'.mb_strtolower(trim(is_string($identifier) ? $identifier : '')));
        });

        // Order placement (web checkout and POST api/v1/checkout): 10 per minute per IP.
        // Same definition as the Order module's limiter, so the result does not depend on boot order.
        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(10)->by('checkout|'.$request->ip());
        });

        // Public order tracking by token (GET api/v1/orders/track/{token}): 30 per minute per IP.
        RateLimiter::for('tracking', function (Request $request) {
            return Limit::perMinute(30)->by('tracking|'.$request->ip());
        });
    }
}
