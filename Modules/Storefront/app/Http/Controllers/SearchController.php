<?php

namespace Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Product\Models\Product;
use Modules\Product\Services\CatalogService;
use Modules\Product\Services\PricingService;
use Modules\Storefront\Http\Requests\SearchSuggestRequest;

/**
 * GET /search/suggest?q= (throttled). Returns only public display fields: never cost price, stock
 * counts, SKU internals or ids beyond what the product URL already reveals.
 */
class SearchController extends Controller
{
    public const LIMIT = 6;

    public function suggest(SearchSuggestRequest $request, CatalogService $catalog, PricingService $pricing): JsonResponse
    {
        $products = $catalog->forListing(['q' => $request->validated('q'), 'sort' => 'popular'], self::LIMIT);

        return response()->json([
            'success' => true,
            'message' => __('storefront::shop.suggestions_loaded'),
            'data' => collect($products->items())->map(function (Product $product) use ($pricing) {
                $price = $pricing->priceBreakdown($product);

                return [
                    'name' => $product->tr('name'),
                    'url' => route('shop.product', $product->slug),
                    'image' => $product->imageUrl('thumb'),
                    'category' => $product->category?->tr('name'),
                    'price' => money($price['selling']),
                    'regular_price' => $price['has_discount'] ? money($price['regular']) : null,
                    'discount_percentage' => $price['has_discount'] ? $price['discount_percentage'] : null,
                ];
            })->values()->all(),
            'meta' => [
                'total' => $products->total(),
                'search_url' => route('shop.search', ['q' => $request->validated('q')]),
            ],
        ]);
    }
}
