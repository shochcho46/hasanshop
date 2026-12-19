<?php

namespace Modules\Order\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Order\Http\Requests\Api\MyOrdersRequest;
use Modules\Order\Models\Order;
use Modules\Order\Transformers\OrderResource;
use Modules\Order\Transformers\OrderTrackingResource;

/**
 * The authenticated customer's orders (auth:api). Lookups are scoped to the customer's own orders and
 * checked with OrderPolicy, so another customer's order is a 404.
 */
class MyOrderController extends Controller
{
    use ApiResponseTrait;

    /** GET api/v1/my-orders */
    public function index(MyOrdersRequest $request): JsonResponse
    {
        $orders = Order::query()
            ->ownedBy($this->customer($request))
            ->when($request->validated('status'), fn ($q, $status) => $q->status($status))
            ->withCount('items')
            ->latest()
            ->orderByDesc('id')
            ->paginate($request->perPage());

        return $this->successResponse(OrderResource::collection($orders), __('order::api.orders_loaded'));
    }

    /** GET api/v1/my-orders/{id}: by id or order number. */
    public function show(Request $request, string $order): JsonResponse
    {
        $found = $this->find($request, $order)->load('items');

        return $this->successResponse(new OrderResource($found), __('order::api.order_loaded'));
    }

    /** GET api/v1/my-orders/{id}/tracking: status timeline, items, totals and courier tracking. */
    public function tracking(Request $request, string $order): JsonResponse
    {
        return $this->successResponse(new OrderTrackingResource($this->find($request, $order)), __('order::api.tracking_loaded'));
    }

    private function customer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user('api');

        return $user;
    }

    private function find(Request $request, string $value): Order
    {
        $user = $this->customer($request);

        $order = Order::query()
            ->ownedBy($user)
            ->where(fn ($q) => ctype_digit($value)
                ? $q->whereKey((int) $value)->orWhere('order_number', $value)
                : $q->where('order_number', strtoupper($value)))
            ->firstOrFail();

        // Defence in depth: the policy is owner-only as well.
        abort_unless($user->can('view', $order), 404);

        return $order;
    }
}
