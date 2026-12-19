<?php

namespace Modules\Category\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Category\Models\Category;
use Modules\Category\Transformers\CategoryResource;
use Modules\Product\Http\Requests\Api\ProductIndexRequest;
use Modules\Product\Services\CatalogService;
use Modules\Product\Transformers\ProductResource;

/** Public category API (active categories only). */
class CategoryController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly CatalogService $catalog) {}

    /** GET api/v1/categories */
    public function index(): JsonResponse
    {
        return $this->successResponse(CategoryResource::collection($this->catalog->categories()), __('category::admin.api_loaded'));
    }

    /** GET api/v1/categories/{id}/products: by id or slug; the listing filters (except category_id) apply. */
    public function products(ProductIndexRequest $request, string $category): JsonResponse
    {
        $query = Category::query()->active();
        $found = ctype_digit($category)
            ? $query->where(fn ($q) => $q->whereKey((int) $category)->orWhere('slug', $category))->first()
            : $query->where('slug', $category)->first();

        if ($found === null) {
            return $this->errorResponse(__('api.not_found'), 404);
        }

        $products = $this->catalog->forListing(['category' => $found->id] + $request->filters(), $request->perPage());

        return $this->successResponse(ProductResource::collection($products), __('category::admin.api_products_loaded'), 200, [
            'category' => (new CategoryResource($found))->resolve($request),
        ]);
    }
}
