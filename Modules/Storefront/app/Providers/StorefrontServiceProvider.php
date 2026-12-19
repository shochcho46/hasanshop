<?php

namespace Modules\Storefront\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Modules\Storefront\View\Composers\CartSuggestionsComposer;
use Modules\Storefront\View\Composers\CheckoutAddressesComposer;
use Modules\Storefront\View\Composers\ShopLayoutComposer;
use Nwidart\Modules\Support\ModuleServiceProvider;

/**
 * Public storefront ("Aurora Bazaar"): Blade pages, the shop layout and its assets.
 * Controllers are thin and only call the Catalog / Cart / Setting / User services.
 */
class StorefrontServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'Storefront';

    protected string $nameLower = 'storefront';

    /**
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Header, footer, drawer and tab bar data for every page that uses the shop layout.
        View::composer(['storefront::layouts.shop', 'storefront::home'], ShopLayoutComposer::class);

        // Suggestions for the empty cart page (Cart module view, re-skinned by the storefront).
        View::composer('cart::index', CartSuggestionsComposer::class);

        // Saved-address picker on the (Order module) checkout page, for logged-in customers.
        View::composer('order::checkout.create', CheckoutAddressesComposer::class);

        // Live search suggestions: 30 per minute per IP.
        RateLimiter::for('search-suggest', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }
}
