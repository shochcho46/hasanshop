<?php

namespace Modules\Cart\Http\Controllers;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Cart\DataTransferObjects\CartSummary;
use Modules\Cart\Http\Requests\AddCartItemRequest;
use Modules\Cart\Http\Requests\UpdateCartItemRequest;
use Modules\Cart\Models\Cart;
use Modules\Cart\Services\CartService;
use Modules\Cart\Transformers\CartResource;

/**
 * Storefront cart (web guard). The guest cart token lives in the session under "cart_token".
 * Mutations answer JSON (summary + count) when the request expects JSON, otherwise redirect back.
 */
class CartController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly CartService $carts) {}

    public function index(Request $request): View
    {
        return view('cart::index', [
            'summary' => $this->carts->summary($this->cart($request, create: false)),
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        return $this->successResponse(new CartResource($this->carts->summary($this->cart($request, create: false))), __('cart::cart.loaded'));
    }

    public function store(AddCartItemRequest $request): JsonResponse|RedirectResponse
    {
        $cart = $this->cart($request, create: true);
        $this->carts->add($cart, (int) $request->validated('product_id'), $request->quantity());

        return $this->respond($request, $this->carts->summary($cart), __('cart::cart.added'));
    }

    public function update(UpdateCartItemRequest $request, string $item): JsonResponse|RedirectResponse
    {
        $cart = $this->cart($request, create: false) ?? abort(404);
        $quantity = (int) $request->validated('quantity');
        $this->carts->update($cart, (int) $item, $quantity);

        return $this->respond($request, $this->carts->summary($cart), $quantity === 0 ? __('cart::cart.removed') : __('cart::cart.updated'));
    }

    public function destroy(Request $request, string $item): JsonResponse|RedirectResponse
    {
        $cart = $this->cart($request, create: false) ?? abort(404);
        $this->carts->remove($cart, (int) $item);

        return $this->respond($request, $this->carts->summary($cart), __('cart::cart.removed'));
    }

    private function cart(Request $request, bool $create): ?Cart
    {
        $user = $request->user('web');
        $user = $user instanceof User ? $user : null;
        $session = $request->session();

        $cart = $this->carts->resolve($user, $session->get(CartService::SESSION_KEY), $create);

        if ($user !== null) {
            $session->forget(CartService::SESSION_KEY);
        } elseif ($cart !== null) {
            $session->put(CartService::SESSION_KEY, $cart->token);
        }

        return $cart;
    }

    private function respond(Request $request, CartSummary $summary, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return $this->successResponse(new CartResource($summary), $message, 200, ['count' => $summary->count()]);
        }

        return redirect()->back(302, [], route('shop.cart.index'))
            ->with(['message' => $message, 'alert-type' => 'success']);
    }
}
