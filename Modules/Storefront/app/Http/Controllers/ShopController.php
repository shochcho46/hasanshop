<?php

namespace Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Modules\Category\Models\Category;
use Modules\Product\Services\CatalogService;
use Modules\Storefront\Http\Requests\ShopFilterRequest;

/**
 * Product listings: /shop, /category/{slug} and /search?q= share one view.
 * "Load more" asks for ?partial=1 with Accept: application/json and gets the next cards as HTML.
 */
class ShopController extends Controller
{
    public const PER_PAGE = 24;

    public function __construct(private readonly CatalogService $catalog) {}

    public function index(ShopFilterRequest $request): View|JsonResponse
    {
        $filters = $request->filters();
        $category = null;

        if ($filters['category'] !== null) {
            $category = $this->findCategory($filters['category']);
            $filters['category'] = $category?->id;
        }

        return $this->render($request, $filters, $category, 'shop');
    }

    public function category(ShopFilterRequest $request, string $slug): View|JsonResponse
    {
        $category = $this->findCategory($slug) ?? abort(404);
        $filters = ['category' => $category->id] + $request->filters();

        return $this->render($request, $filters, $category, 'category');
    }

    public function search(ShopFilterRequest $request): View|JsonResponse
    {
        $filters = $request->filters();
        $filters['category'] = null;

        return $this->render($request, $filters, null, 'search');
    }

    private function render(ShopFilterRequest $request, array $filters, ?Category $category, string $mode): View|JsonResponse
    {
        $products = $this->catalog->forListing(array_filter($filters, fn ($v) => $v !== null), self::PER_PAGE);

        if ($request->boolean('partial') && $request->expectsJson()) {
            return response()->json([
                'success' => true,
                'html' => view('storefront::shop.partials.cards', ['products' => $products])->render(),
                'next' => $products->nextPageUrl(),
            ]);
        }

        $title = match ($mode) {
            'category' => $category->tr('name'),
            'search' => filled($filters['q']) ? __('storefront::shop.results_for', ['q' => $filters['q']]) : __('storefront::shop.search'),
            default => __('storefront::shop.shop_all'),
        };

        return view('storefront::shop.index', [
            'products' => $products,
            'filters' => $filters,
            'category' => $category,
            'categories' => $this->catalog->categories()->filter(fn ($c) => $c->products_count > 0)->values(),
            'mode' => $mode,
            'title' => $title,
            'sorts' => [
                'latest' => __('storefront::shop.sort_latest'),
                'popular' => __('storefront::shop.sort_popular'),
                'price_asc' => __('storefront::shop.sort_price_asc'),
                'price_desc' => __('storefront::shop.sort_price_desc'),
            ],
        ]);
    }

    private function findCategory(string $slug): ?Category
    {
        return Category::query()->active()->where('slug', $slug)->first();
    }
}
