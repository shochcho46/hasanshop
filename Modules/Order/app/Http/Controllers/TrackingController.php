<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Order\Contracts\ShipmentTrackingProvider;
use Modules\Order\Http\Requests\TrackOrderLookupRequest;
use Modules\Order\Services\OrderService;
use Modules\Order\Transformers\OrderTrackingResource;

/**
 * Public order tracking. /track/{token} shows the order (masked phone, area only); /track looks an order
 * up by order number + phone and redirects to the token URL only when both match.
 */
class TrackingController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function show(string $token, ShipmentTrackingProvider $shipments): View
    {
        $order = $this->orders->findByTrackingToken($token) ?? abort(404);
        $order->load(['items', 'histories']);

        return view('order::track.show', [
            'order' => $order,
            'timeline' => OrderTrackingResource::timeline($order),
            'shipment' => $shipments->forOrder($order),
        ]);
    }

    public function lookup(Request $request): View|RedirectResponse
    {
        if (! $request->hasAny(['order_number', 'phone'])) {
            return view('order::track.lookup');
        }

        $rules = new TrackOrderLookupRequest;
        $validator = Validator::make($request->only(['order_number', 'phone']), $rules->rules(), [], $rules->attributes());

        if ($validator->fails()) {
            return view('order::track.lookup', ['errorBag' => $validator->errors()]);
        }

        $data = $validator->validated();
        $order = $this->orders->findForLookup($data['order_number'], $data['phone']);

        if ($order === null) {
            // One message for every mismatch: it never reveals whether the order number exists.
            return view('order::track.lookup', [
                'notFound' => __('order::track.not_found'),
            ]);
        }

        return redirect()->route('shop.track', $order->tracking_token);
    }
}
