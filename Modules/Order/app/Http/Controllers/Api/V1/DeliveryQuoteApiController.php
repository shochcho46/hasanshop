<?php

namespace Modules\Order\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Modules\Order\Http\Requests\Api\ApiDeliveryQuoteRequest;
use Modules\Order\Services\DeliveryFeeService;

/**
 * GET api/v1/delivery/quote: the fee DeliveryFeeService would charge for an items total and zone (for
 * the app's live order summary). Checkout recomputes the fee itself; this value is informational.
 */
class DeliveryQuoteApiController extends Controller
{
    use ApiResponseTrait;

    public function __invoke(ApiDeliveryQuoteRequest $request, DeliveryFeeService $fees): JsonResponse
    {
        $itemsTotal = Money::of((string) $request->validated('items_total'));
        $zone = $request->validated('zone');
        $fee = $fees->quote($itemsTotal, $zone);
        $threshold = $fees->freeThreshold();

        return $this->successResponse([
            'items_total' => $itemsTotal->toDecimal(),
            'zone' => $zone,
            'location_based' => $fees->locationBased(),
            'delivery_fee' => $fee->toDecimal(),
            'payable' => $itemsTotal->add($fee)->toDecimal(),
            'free_delivery_threshold' => $threshold?->toDecimal(),
            'free_delivery_remaining' => $threshold !== null && $threshold->greaterThan($itemsTotal)
                ? $threshold->subtract($itemsTotal)->toDecimal()
                : null,
        ], __('order::checkout.fee_calculated'));
    }
}
