<?php

namespace Modules\Order\Http\Controllers;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Money;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\Cart\Models\Cart;
use Modules\Cart\Services\CartService;
use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Http\Requests\DeliveryQuoteRequest;
use Modules\Order\Http\Requests\PlaceOrderRequest;
use Modules\Order\Services\CheckoutService;
use Modules\Order\Services\DeliveryFeeService;
use Modules\Order\Transformers\OrderTrackingResource;
use Modules\User\Services\AddressService;

/**
 * Storefront checkout (web guard). A minimal working form; phase 10 designs the page.
 * Prices are never read from the request: CheckoutService re-prices the cart from the products table.
 */
class CheckoutController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly CartService $carts,
        private readonly CheckoutService $checkout,
        private readonly DeliveryFeeService $fees,
        private readonly PaymentMethodResolver $paymentMethods,
    ) {}

    public function create(Request $request, AddressService $addresses): View|RedirectResponse
    {
        $user = $this->user($request);

        if ($user === null && ! $this->checkout->guestCheckoutEnabled()) {
            return redirect()->guest(route('login'))
                ->with(['message' => __('order::checkout.login_required'), 'alert-type' => 'info']);
        }

        $cart = $this->cart($request, create: false);
        $summary = $this->carts->summary($cart);

        if ($summary->isEmpty()) {
            return redirect()->route('shop.cart.index')
                ->with(['message' => __('order::checkout.cart_empty'), 'alert-type' => 'info']);
        }

        $default = $user !== null ? $addresses->defaultFor($user) : null;

        return view('order::checkout.create', [
            'summary' => $summary,
            'zones' => $this->fees->zones(),
            'paymentMethods' => $this->paymentMethods->available(),
            'locationBased' => $this->fees->locationBased(),
            // A fresh key per page load: a double submit of this form places one order only.
            'idempotencyKey' => (string) Str::uuid(),
            'prefill' => [
                'name' => $default->recipient_name ?? $user?->name,
                'phone' => $default->phone ?? $user?->phone,
                'address' => $default !== null ? $default->fullAddress() : null,
                'zone' => $default->zone ?? null,
            ],
        ]);
    }

    public function store(PlaceOrderRequest $request): JsonResponse|RedirectResponse
    {
        $user = $this->user($request);

        try {
            $order = $this->checkout->place($request->toCheckoutData(), $user, $this->cart($request, create: true));
        } catch (AuthenticationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 401);
            }

            return redirect()->guest(route('login'))->with(['message' => $e->getMessage(), 'alert-type' => 'info']);
        }

        $successUrl = route('shop.order.success', $order->tracking_token);

        // Online orders go straight to the payment module, which starts the gateway session (phase 06).
        if ($order->payment_status === PaymentStatus::Pending && Route::has('shop.payment.start')) {
            $successUrl = route('shop.payment.start', $order->tracking_token);
        }

        if ($request->expectsJson()) {
            return $this->successResponse(
                new OrderTrackingResource($order),
                __('order::checkout.placed'),
                201,
                ['redirect' => $successUrl],
            );
        }

        return redirect()->to($successUrl, 303);
    }

    /** Live delivery fee for the order summary: GET /checkout/quote?zone=inside_dhaka */
    public function quote(DeliveryQuoteRequest $request): JsonResponse
    {
        $zone = $request->validated('zone');
        $summary = $this->carts->summary($this->cart($request, create: false));
        $itemsTotal = $summary->itemsTotal;
        $fee = $summary->isEmpty() ? Money::zero() : $this->fees->quote($itemsTotal, $zone);
        $threshold = $this->fees->freeThreshold();

        return $this->successResponse([
            'zone' => $zone,
            'items_total' => $itemsTotal->toDecimal(),
            'delivery_fee' => $fee->toDecimal(),
            'payable' => $itemsTotal->add($fee)->toDecimal(),
            'free_delivery_threshold' => $threshold?->toDecimal(),
        ], __('order::checkout.fee_calculated'));
    }

    private function user(Request $request): ?User
    {
        $user = $request->user('web');

        return $user instanceof User ? $user : null;
    }

    private function cart(Request $request, bool $create): ?Cart
    {
        $user = $this->user($request);
        $session = $request->session();
        $cart = $this->carts->resolve($user, $session->get(CartService::SESSION_KEY), $create);

        if ($user !== null) {
            $session->forget(CartService::SESSION_KEY);
        } elseif ($cart !== null) {
            $session->put(CartService::SESSION_KEY, $cart->token);
        }

        return $cart;
    }
}
