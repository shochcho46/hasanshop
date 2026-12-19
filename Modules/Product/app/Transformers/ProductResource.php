<?php

namespace Modules\Product\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Route;
use Modules\Product\Models\Product;
use Modules\Product\Services\PricingService;

/**
 * Public product card (listings, home sections, search).
 *
 * Prices are decimal strings computed by PricingService; discount_percentage is an integer. Image URLs
 * are absolute and use the media-library conversions (thumb 400w, card 800w, large 1600w webp; the
 * original file is used until a conversion exists, then a placeholder). Never includes cost_price,
 * the exact stock count (except when low), or admin-only fields.
 *
 * @mixin Product
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;
        $price = app(PricingService::class)->priceBreakdown($product);
        $availability = $product->availability();

        return [
            'id' => $product->id,
            // Bangla i18n: text fields follow the request locale (Accept-Language); the raw Bangla values are included too.
            'name' => $product->tr('name'),
            'name_bn' => $product->name_bn,
            'slug' => $product->slug,
            'sku' => $product->sku,
            'short_description' => $product->tr('short_description'),
            'short_description_bn' => $product->short_description_bn,
            'category' => $product->relationLoaded('category') && $product->category !== null ? [
                'id' => $product->category->id,
                'name' => $product->category->tr('name'),
                'name_bn' => $product->category->name_bn,
                'slug' => $product->category->slug,
            ] : null,
            'regular_price' => $price['regular'],
            'selling_price' => $price['selling'],
            'discount_amount' => $price['discount_amount'],
            'discount_percentage' => (int) $price['discount_percentage'],
            'has_discount' => (bool) $price['has_discount'],
            'is_featured' => (bool) $product->is_featured,
            'availability' => [
                'status' => $availability->value,
                'label' => $availability->label(),
                'purchasable' => $availability->isPurchasable(),
            ],
            'images' => [
                'thumb' => url($product->imageUrl('thumb')),
                'card' => url($product->imageUrl('card')),
                'large' => url($product->imageUrl('large')),
            ],
            'web_url' => Route::has('shop.product') ? route('shop.product', $product->slug) : null,
        ];
    }
}
