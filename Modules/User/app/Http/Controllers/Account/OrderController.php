<?php

namespace Modules\User\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\User\Exceptions\PhoneNotVerified;
use Modules\User\Services\GuestOrderClaimService;

/**
 * The customer's own orders (Modules\Order). Without the Order module these pages show
 * "no orders yet". Detail access is scoped to the customer and checked by OrderPolicy.
 */
class OrderController extends Controller
{
    public function index(Request $request, GuestOrderClaimService $claims): View
    {
        /** @var User $user */
        $user = $request->user();
        $ordersAvailable = User::hasOrdersModule();

        $orders = $ordersAvailable
            ? $user->orders()->latest('id')->paginate(10)
            : new LengthAwarePaginator([], 0, 10);

        return view('user::account.orders.index', [
            'orders' => $orders,
            'ordersAvailable' => $ordersAvailable,
            'canClaim' => $claims->canClaim($user),
            'claimableCount' => $claims->claimableCount($user),
        ]);
    }

    public function show(Request $request, string $order): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless(User::hasOrdersModule(), 404);

        // Scoped to the signed-in customer: another customer's order number is a 404.
        $model = $user->orders()->where('order_number', $order)->firstOrFail();
        $this->authorize('view', $model);
        $model->load(['items', 'histories']);

        // Phase 11: courier block (provider, tracking code, link) for the detail page; null when none.
        $courier = interface_exists(ShipmentTrackingProvider::class) && app()->bound(ShipmentTrackingProvider::class)
            ? app(ShipmentTrackingProvider::class)->forOrder($model)
            : null;

        return view('user::account.orders.show', ['order' => $model, 'courier' => $courier]);
    }

    public function claim(Request $request, GuestOrderClaimService $claims): RedirectResponse
    {
        try {
            $count = $claims->claimGuestOrders($request->user());
        } catch (PhoneNotVerified $e) {
            return redirect()->route('account.phone.show')->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        $message = $count > 0
            ? trans_choice('user::account.flash.orders_linked', $count, ['count' => localized_number($count)])
            : __('user::account.flash.no_guest_orders');

        return redirect()->route('account.orders.index')->with(['message' => $message, 'alert-type' => 'success']);
    }
}
