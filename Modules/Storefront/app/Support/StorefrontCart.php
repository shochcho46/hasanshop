<?php

namespace Modules\Storefront\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Modules\Cart\Models\Cart;
use Modules\Cart\Services\CartService;
use Throwable;

/**
 * The web cart of the current visitor, resolved exactly like the Cart module's controller does:
 * customers get their persistent cart, guests the cart named by the session token.
 */
class StorefrontCart
{
    private ?int $count = null;

    public function __construct(private readonly CartService $carts) {}

    public function resolve(Request $request, bool $create): ?Cart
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

    /**
     * Units in the cart for the header badge. Read-only and cheap: it never creates a cart and never
     * re-prices (the cart page and the drawer show the authoritative, re-priced summary).
     */
    public function count(Request $request): int
    {
        if ($this->count !== null) {
            return $this->count;
        }

        try {
            $user = $request->user('web');

            if ($user instanceof User) {
                $cart = Cart::query()->where('user_id', $user->getKey())->first();
            } else {
                $token = $request->hasSession() ? $request->session()->get(CartService::SESSION_KEY) : null;
                $cart = $this->carts->findGuestCart(is_string($token) ? $token : null);
            }

            return $this->count = $cart ? (int) $cart->items()->sum('quantity') : 0;
        } catch (Throwable $e) {
            report($e);

            return $this->count = 0;
        }
    }
}
