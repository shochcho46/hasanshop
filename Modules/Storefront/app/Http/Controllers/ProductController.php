<?php

namespace Modules\Storefront\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Cart\Http\Requests\AddCartItemRequest;
use Modules\Cart\Services\CartService;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Services\CatalogService;
use Modules\Product\Services\InventoryService;
use Modules\Product\Services\PricingService;
use Modules\Product\Services\ProductService;
use Modules\Storefront\Support\ProductMedia;
use Modules\Storefront\Support\StorefrontCart;
use Throwable;

/** Product detail page and "Buy now" (add to the cart, then straight to checkout). */
class ProductController extends Controller
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function show(string $slug, PricingService $pricing, InventoryService $inventory, ProductService $products, CartService $carts): View
    {
        $product = $this->catalog->findActiveBySlugOrId($slug) ?? abort(404);

        try {
            $products->incrementViews($product);
        } catch (Throwable $e) {
            report($e);
        }

        $related = $this->catalog->query()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->latest()
            ->limit(8)
            ->get();

        $availability = $inventory->availability($product);

        return view('storefront::product.show', [
            'product' => $product,
            'price' => $pricing->priceBreakdown($product),
            'availability' => $availability,
            // The exact count is only shown when stock is low.
            'stockLeft' => $availability === StockAvailability::LowStock ? (int) $product->stock_quantity : null,
            'maxQty' => $carts->maxQuantity($product),
            'gallery' => ProductMedia::gallery($product),
            'related' => $related,
        ]);
    }

    public function buyNow(AddCartItemRequest $request, StorefrontCart $cart, CartService $carts): RedirectResponse
    {
        $carts->add($cart->resolve($request, create: true), (int) $request->validated('product_id'), $request->quantity());

        return redirect()->route('shop.checkout');
    }
}
