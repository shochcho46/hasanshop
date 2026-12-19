<?php

namespace Modules\Product\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Product\Http\Requests\Api\ProductIndexRequest;
use Modules\Product\Http\Requests\Api\ProductSearchRequest;
use Modules\Product\Services\CatalogService;
use Modules\Product\Transformers\ProductDetailResource;
use Modules\Product\Transformers\ProductResource;

/**
 * Public catalog API. All queries go through CatalogService, which only returns active products in
 * active, non-deleted categories.
 */
class ProductController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly CatalogService $catalog) {}

    /** GET api/v1/products */
    public function index(ProductIndexRequest $request): JsonResponse
    {
        $products = $this->catalog->forListing($request->filters(), $request->perPage());

        return $this->successResponse(ProductResource::collection($products), __('product::api.products_loaded'));
    }

    /** GET api/v1/products/{id}: by id or slug. */
    public function show(string $product): JsonResponse
    {
        $found = $this->catalog->findActiveBySlugOrId($product);

        if ($found === null) {
            return $this->errorResponse(__('api.not_found'), 404);
        }

        return $this->successResponse(new ProductDetailResource($found), __('product::api.product_loaded'));
    }

    /** GET api/v1/search?q= */
    public function search(ProductSearchRequest $request): JsonResponse
    {
        $products = $this->catalog->forListing($request->filters(), $request->perPage());

        return $this->successResponse(ProductResource::collection($products), __('product::api.search_results'), 200, [
            'query' => $request->validated('q'),
        ]);
    }
}
