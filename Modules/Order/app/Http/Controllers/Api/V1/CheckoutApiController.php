<?php

namespace Modules\Order\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;
use Modules\Cart\Models\Cart;
use Modules\Cart\Services\CartService;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Http\Requests\Api\ApiCheckoutRequest;
use Modules\Order\Models\Order;
use Modules\Order\Services\CheckoutService;
use Modules\Order\Transformers\OrderResource;

/**
 * POST api/v1/checkout. The cart comes from the X-Cart-Token header (or the customer's persistent cart
 * when a valid bearer token is sent). All the work (idempotency, locking, re-pricing, stock, the order
 * and its history) is CheckoutService::place(); this controller only maps the result to HTTP:
 * 201 for a new order, 200 with the same order when the idempotency key was already used.
 */
class CheckoutApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly CartService $carts,
        private readonly CheckoutService $checkout,
    ) {}

    public function store(ApiCheckoutRequest $request): JsonResponse
    {
        $authUser = auth('api')->user();
        $user = $authUser instanceof User ? $authUser : null;
        $data = $request->toCheckoutData();

        $repeat = $data->idempotencyKey !== null
            && Order::query()->where('idempotency_key', $data->idempotencyKey)->exists();

        // No cart yet: an unsaved cart has no lines, so CheckoutService answers 422 "Your cart is empty."
        // (or returns the existing order for a repeated key) without writing anything.
        $cart = $this->carts->resolve($user, $request->header(CartService::HEADER), create: false) ?? new Cart;

        try {
            $order = $this->checkout->place($data, $user, $cart);
        } catch (AuthenticationException $e) {
            return $this->errorResponse($e->getMessage(), 401);
        }

        $order->loadMissing('items');
        $payload = (new OrderResource($order))->resolve($request);
        $payload['payment'] = [
            'method' => $order->payment_method,
            'status' => $order->payment_status->value,
            // Online orders: the app opens this URL in a WebView to start the gateway session.
            'redirect_url' => $order->payment_status === PaymentStatus::Pending && Route::has('shop.payment.start')
                ? route('shop.payment.start', $order->tracking_token)
                : null,
        ];

        return $repeat
            ? $this->successResponse($payload, __('order::checkout.already_placed'), 200)
            : $this->successResponse($payload, __('order::checkout.placed'), 201);
    }
}
