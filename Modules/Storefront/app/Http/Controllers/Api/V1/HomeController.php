<?php

namespace Modules\Storefront\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Category\Transformers\CategoryResource;
use Modules\Product\Services\CatalogService;
use Modules\Product\Transformers\ProductResource;
use Modules\Setting\Services\SettingService;

/**
 * GET api/v1/home: everything the app's home screen needs in one call (hero, announcement, categories
 * and the cached home sections from CatalogService).
 */
class HomeController extends Controller
{
    use ApiResponseTrait;

    private const SECTION_SIZE = 8;

    public function __construct(
        private readonly CatalogService $catalog,
        private readonly SettingService $settings,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        $heroImage = $this->settings->fileUrl('general.hero_image');

        return $this->successResponse([
            'hero' => [
                'title' => $this->settings->get('general.hero_title') ?: null,
                'subtitle' => $this->settings->get('general.hero_subtitle') ?: null,
                'image' => $heroImage !== null ? url($heroImage) : null,
            ],
            'announcement_text' => $this->settings->get('general.announcement_text') ?: null,
            'categories' => CategoryResource::collection($this->catalog->categories())->resolve($request),
            'featured' => ProductResource::collection($this->catalog->featured(self::SECTION_SIZE))->resolve($request),
            'latest' => ProductResource::collection($this->catalog->latest(self::SECTION_SIZE))->resolve($request),
            'best_sellers' => ProductResource::collection($this->catalog->bestSelling(self::SECTION_SIZE))->resolve($request),
            'discounted' => ProductResource::collection($this->catalog->discounted(self::SECTION_SIZE))->resolve($request),
        ], __('storefront::shop.home_loaded'));
    }
}
