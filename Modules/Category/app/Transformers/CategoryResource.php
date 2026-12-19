<?php

namespace Modules\Category\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;
use Modules\Category\Models\Category;

/**
 * Public category: id, name, slug, description, image (absolute thumb conversion URL or null) and the
 * number of active products (when counted).
 *
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Category $category */
        $category = $this->resource;
        $image = $category->imageUrl('thumb');

        return [
            'id' => $category->id,
            // Bangla i18n: name/description follow the request locale (Accept-Language); raw Bangla fields too.
            'name' => $category->tr('name'),
            'name_bn' => $category->name_bn,
            'slug' => $category->slug,
            'description' => $category->tr('description'),
            'description_bn' => $category->description_bn,
            'image' => $image !== null ? url($image) : null,
            'products_count' => $category->products_count !== null ? (int) $category->products_count : null,
            'web_url' => Route::has('shop.category') ? route('shop.category', $category->slug) : null,
        ];
    }
}
