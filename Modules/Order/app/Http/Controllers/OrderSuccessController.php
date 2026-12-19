<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Order\Services\OrderService;

/** "Thank you" page after checkout. The 40-character tracking token is the only key. */
class OrderSuccessController extends Controller
{
    public function show(string $token, OrderService $orders): View
    {
        $order = $orders->findByTrackingToken($token) ?? abort(404);

        return view('order::checkout.success', ['order' => $order->load('items')]);
    }
}
