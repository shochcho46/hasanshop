<?php

namespace Modules\Storefront\View\Composers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Modules\Product\Services\CatalogService;
use Modules\Setting\Services\SettingService;
use Modules\Storefront\Support\StaticPages;
use Modules\Storefront\Support\StorefrontCart;
use Modules\User\Services\CustomerService;
use Throwable;

/**
 * Shared data for storefront::layouts.shop: branding, menu categories, footer links, the cart badge.
 * Computed once per request (cached on the request attributes). Every lookup is fail-safe so error pages (404) still render.
 */
class ShopLayoutComposer
{
    private const ATTRIBUTE = 'storefront.shop';

    public function __construct(
        private readonly Request $request,
        private readonly SettingService $settings,
        private readonly CatalogService $catalog,
        private readonly StorefrontCart $cart,
    ) {}

    public function compose(View $view): void
    {
        // Built once per request (cached on the request), however many views ask for it.
        if (! $this->request->attributes->has(self::ATTRIBUTE)) {
            $this->request->attributes->set(self::ATTRIBUTE, $this->build());
        }

        $view->with('shop', $this->request->attributes->get(self::ATTRIBUTE));
    }

    /** @return array<string, mixed> */
    private function build(): array
    {
        $user = $this->request->user('web');

        return [
            'name' => (string) $this->safe(fn () => $this->settings->get('general.store_name'), null) ?: config('app.name'),
            'logo' => $this->safe(fn () => $this->settings->fileUrl('general.logo'), null),
            'favicon' => $this->safe(fn () => $this->settings->fileUrl('general.favicon'), null),
            'phone' => $this->safe(fn () => $this->settings->get('general.phone'), null),
            'email' => $this->safe(fn () => $this->settings->get('general.email'), null),
            'address' => $this->safe(fn () => $this->settings->get('general.address'), null),
            'announcement' => $this->safe(fn () => $this->settings->get('general.announcement_text'), null),
            'social' => array_filter([
                'facebook' => $this->safe(fn () => $this->settings->get('general.facebook'), null),
                'instagram' => $this->safe(fn () => $this->settings->get('general.instagram'), null),
                'youtube' => $this->safe(fn () => $this->settings->get('general.youtube'), null),
                'tiktok' => $this->safe(fn () => $this->settings->get('general.tiktok'), null),
            ]),
            'categories' => $this->safe(fn () => $this->catalog->categories()->filter(fn ($c) => $c->products_count > 0)->values(), new Collection),
            'pages' => $this->safe(fn () => StaticPages::links(), []),
            'registration' => (bool) $this->safe(fn () => CustomerService::registrationEnabled(), true),
            'cod' => (bool) $this->safe(fn () => $this->settings->get('checkout.cod_enabled', true), true),
            'cartCount' => $this->cart->count($this->request),
            'user' => $user instanceof User ? $user : null,
        ];
    }

    private function safe(callable $callback, mixed $fallback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            report($e);

            return $fallback;
        }
    }
}
