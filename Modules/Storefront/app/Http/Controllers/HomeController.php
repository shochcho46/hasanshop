<?php

namespace Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Modules\Product\Services\CatalogService;
use Modules\Setting\Services\SettingService;
use Throwable;

/** Home page (route name "home"). Every section comes from the cached CatalogService and hides when empty. */
class HomeController extends Controller
{
    public function __construct(private readonly CatalogService $catalog, private readonly SettingService $settings) {}

    public function __invoke(): View
    {
        $featured = $this->load(fn () => $this->catalog->featured(7));
        $latest = $this->load(fn () => $this->catalog->latest(8));

        return view('storefront::home', [
            'hero' => [
                'title' => $this->settings->get('general.hero_title') ?: __('storefront::shop.hero_title_default'),
                'subtitle' => $this->settings->get('general.hero_subtitle') ?: __('storefront::shop.hero_subtitle_default'),
                'image' => $this->settings->fileUrl('general.hero_image'),
                // Floating cut-outs in the hero: featured products first, then the newest ones.
                'products' => $featured->concat($latest)->unique('id')->take(4)->values(),
            ],
            'categories' => $this->load(fn () => $this->catalog->categories()->filter(fn ($c) => $c->products_count > 0)->values()),
            'featured' => $featured,
            'deals' => $this->load(fn () => $this->catalog->discounted(8)),
            'bestSellers' => $this->load(fn () => $this->catalog->bestSelling(8)),
            'latest' => $latest,
            'trust' => [
                'cod' => (bool) $this->settings->get('checkout.cod_enabled', true),
                'freeThreshold' => $this->settings->get('delivery.free_delivery_threshold'),
                'returns' => trim((string) $this->settings->get('pages.returns')) !== '',
                'phone' => $this->settings->get('general.phone'),
            ],
        ]);
    }

    /**
     * A section that cannot be loaded (for example on a fresh install before migrations) is reported and
     * rendered as empty, so the home page itself never fails.
     */
    private function load(callable $query): Collection
    {
        try {
            return $query();
        } catch (Throwable $e) {
            report($e);

            return new Collection;
        }
    }
}
