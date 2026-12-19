<?php

namespace Modules\Product\Transformers;

use Illuminate\Http\Request;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;

/**
 * Public product detail: the card fields plus the description, the gallery (absolute conversion URLs)
 * and the purchasable quantity limit. The stock count is shown only when stock is low (as on the
 * storefront). Never includes cost_price.
 *
 * @mixin Product
 */
class ProductDetailResource extends ProductResource
{
    /** Same per-line limit as the cart (CartService::MAX_LINE_QTY). */
    private const MAX_LINE_QTY = 99;

    public function toArray(Request $request): array
    {
        /** @var Product $product */
        $product = $this->resource;
        $inventory = app(InventoryService::class);
        $availability = $product->availability();
        $tracked = $inventory->isTracked($product);

        $data = parent::toArray($request);

        $data['description'] = $product->tr('description');
        $data['description_bn'] = $product->description_bn;
        $data['availability']['quantity'] = $tracked && $availability === StockAvailability::LowStock
            ? max(0, (int) $product->stock_quantity)
            : null;
        $data['max_quantity'] = $tracked
            ? max(0, min(self::MAX_LINE_QTY, (int) $product->stock_quantity))
            : self::MAX_LINE_QTY;
        $data['gallery'] = array_map(fn (array $image) => [
            'id' => $image['id'],
            'thumb' => url($image['thumb']),
            'large' => url($image['large']),
        ], $product->galleryImages());

        return $data;
    }
}
