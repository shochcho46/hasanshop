<?php

namespace Modules\Payment\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use Modules\Payment\Exceptions\PaymentInitiationFailed;
use Modules\Payment\Exceptions\PaymentNotAllowed;
use Modules\Payment\Services\PaymentGatewayManager;
use Modules\Payment\Services\PaymentService;
use Modules\Payment\Support\RedirectResult;

/**
 * Customer payment page for an online order: start / retry the gateway payment, or switch to cash on
 * delivery when it is enabled. Phase 10 restyles the view.
 */
class PaymentPageController extends Controller
{
    /** ?result= values => payment::payment.page.result_* */
    private const RESULT_MESSAGES = ['failed', 'cancelled', 'unverified'];

    public function __construct(
        private readonly OrderService $orders,
        private readonly PaymentService $payments,
        private readonly PaymentGatewayManager $gateways,
    ) {}

    public function show(Request $request, string $token): View|RedirectResponse
    {
        $order = $this->order($token);

        if ($order->payment_status === PaymentStatus::Paid || $order->isCod()) {
            return redirect()->route('shop.order.success', $order->tracking_token);
        }

        $result = (string) $request->query('result', '');

        return view('payment::pay.show', [
            'order' => $order->load('items'),
            'resultMessage' => in_array($result, self::RESULT_MESSAGES, true) ? __('payment::payment.page.result_'.$result) : null,
            'canPay' => $this->payments->canPayOnline($order),
            'gateway' => $this->gateways->onlineGateway(),
            'canSwitchToCod' => $this->payments->canSwitchToCod($order),
            'outstanding' => $this->payments->outstanding($order),
        ]);
    }

    public function start(string $token): RedirectResponse
    {
        $order = $this->order($token);

        if ($order->payment_status === PaymentStatus::Paid || $order->isCod()) {
            return redirect()->route('shop.order.success', $order->tracking_token);
        }

        try {
            $result = $this->payments->initiate($order);
        } catch (PaymentNotAllowed|PaymentInitiationFailed $e) {
            return redirect()->route('shop.payment.show', $order->tracking_token)
                ->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        if ($result instanceof RedirectResult) {
            return redirect()->away($result->url);
        }

        return redirect()->route('shop.order.success', $order->tracking_token)->with(['message' => $result->message, 'alert-type' => 'info']);
    }

    public function switchToCod(string $token): RedirectResponse
    {
        $order = $this->order($token);

        try {
            $this->payments->switchToCod($order);
        } catch (PaymentNotAllowed $e) {
            return redirect()->route('shop.payment.show', $order->tracking_token)
                ->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        return redirect()->route('shop.order.success', $order->tracking_token)
            ->with(['message' => __('payment::payment.page.switched_to_cod'), 'alert-type' => 'success']);
    }

    private function order(string $token): Order
    {
        return $this->orders->findByTrackingToken($token) ?? abort(404);
    }
}
