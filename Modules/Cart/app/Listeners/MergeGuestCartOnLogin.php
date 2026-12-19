<?php

namespace Modules\Cart\Listeners;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Modules\Cart\Services\CartService;

/**
 * When a customer logs in on the web guard, the guest cart held in the session is merged into the
 * customer's persistent cart and the session token is forgotten.
 */
class MergeGuestCartOnLogin
{
    public function __construct(
        private readonly CartService $carts,
        private readonly Request $request,
    ) {}

    public function handle(Login $event): void
    {
        if ($event->guard !== 'web' || ! $event->user instanceof User || ! $this->request->hasSession()) {
            return;
        }

        $session = $this->request->session();
        $guestCart = $this->carts->findGuestCart($session->get(CartService::SESSION_KEY));

        if ($guestCart !== null) {
            $this->carts->mergeGuestIntoUser($guestCart, $event->user);
        }

        $session->forget(CartService::SESSION_KEY);
    }
}
