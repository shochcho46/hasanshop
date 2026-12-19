<?php

namespace Modules\Order\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Order\Services\OrderService;
use Modules\Order\Transformers\OrderTrackingResource;

/** GET api/v1/orders/track/{token} (and the older api/v1/track/{token}): public tracking (masked phone, area only). */
class OrderTrackingApiController extends Controller
{
    use ApiResponseTrait;

    public function show(string $token, OrderService $orders): JsonResponse
    {
        $order = $orders->findByTrackingToken($token);

        if ($order === null) {
            return $this->errorResponse(__('order::api.not_found'), 404);
        }

        return $this->successResponse(new OrderTrackingResource($order), __('order::api.order_loaded'));
    }
}
