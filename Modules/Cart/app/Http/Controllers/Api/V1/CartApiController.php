<?php

namespace Modules\Cart\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Cart\Http\Requests\AddCartItemRequest;
use Modules\Cart\Http\Requests\UpdateCartItemRequest;
use Modules\Cart\Models\Cart;
use Modules\Cart\Services\CartService;
use Modules\Cart\Transformers\CartResource;

/**
 * Public cart API. Guests are identified by the X-Cart-Token header (returned in the response body as
 * data.token and in the X-Cart-Token response header). A valid Passport bearer token (auth:api) is used
 * when present, without being required: the customer's persistent cart is used and a guest cart named
 * by X-Cart-Token is merged into it.
 */
class CartApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly CartService $carts) {}

    public function index(Request $request): JsonResponse
    {
        return $this->respond($this->cart($request, create: false), __('cart::cart.loaded'));
    }

    public function store(AddCartItemRequest $request): JsonResponse
    {
        $cart = $this->cart($request, create: true);

        try {
            $this->carts->add($cart, (int) $request->validated('product_id'), $request->quantity());
        } catch (ValidationException $e) {
            // Do not leave an empty guest cart behind when the very first add is refused.
            if ($cart !== null && $cart->wasRecentlyCreated && $cart->isGuest() && ! $cart->items()->exists()) {
                $cart->delete();
            }

            throw $e;
        }

        return $this->respond($cart, __('cart::cart.added_api'));
    }

    public function update(UpdateCartItemRequest $request, string $item): JsonResponse
    {
        $cart = $this->cart($request, create: false) ?? abort(404);
        $quantity = (int) $request->validated('quantity');
        $this->carts->update($cart, (int) $item, $quantity);

        return $this->respond($cart, $quantity === 0 ? __('cart::cart.removed_api') : __('cart::cart.updated'));
    }

    public function destroy(Request $request, string $item): JsonResponse
    {
        $cart = $this->cart($request, create: false) ?? abort(404);
        $this->carts->remove($cart, (int) $item);

        return $this->respond($cart, __('cart::cart.removed_api'));
    }

    private function cart(Request $request, bool $create): ?Cart
    {
        $user = auth('api')->user();

        return $this->carts->resolve($user instanceof User ? $user : null, $request->header(CartService::HEADER), $create);
    }

    private function respond(?Cart $cart, string $message): JsonResponse
    {
        $summary = $this->carts->summary($cart);
        $response = $this->successResponse(new CartResource($summary), $message, 200, ['count' => $summary->count()]);

        if ($cart !== null) {
            $response->headers->set(CartService::HEADER, $cart->token);
        }

        return $response;
    }
}
