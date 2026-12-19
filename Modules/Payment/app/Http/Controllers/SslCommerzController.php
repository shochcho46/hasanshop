<?php

namespace Modules\Payment\Http\Controllers;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Modules\Payment\Gateways\SslCommerzGateway;
use Modules\Payment\Services\PaymentService;
use Modules\Payment\Support\VerificationResult;

/**
 * SSLCommerz callbacks. success / fail / cancel are browser POSTs from the gateway (stateless routes,
 * no CSRF, no session); ipn is the server-to-server notification. All of them re-verify through the
 * validation API: the posted status field is ignored.
 */
class SslCommerzController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly PaymentService $payments) {}

    public function success(Request $request): RedirectResponse|Response
    {
        return $this->finish($this->payments->handleCallback(SslCommerzGateway::ID, $request->post()), 'unverified');
    }

    public function fail(Request $request): RedirectResponse|Response
    {
        return $this->finish($this->payments->handleCallback(SslCommerzGateway::ID, $request->post()), 'failed');
    }

    public function cancel(Request $request): RedirectResponse|Response
    {
        return $this->finish($this->payments->handleCallback(SslCommerzGateway::ID, $request->post()), 'cancelled');
    }

    public function ipn(Request $request): JsonResponse
    {
        $result = $this->payments->handleIpn(SslCommerzGateway::ID, $request);

        if ($result->isValid() || $result->status === VerificationResult::ALREADY_PROCESSED) {
            return $this->successResponse(['status' => $result->status], $result->message);
        }

        $code = $result->status === VerificationResult::UNKNOWN_TRANSACTION ? 404 : 422;

        return $this->errorResponse($result->message, $code);
    }

    /** 303 to a normal GET page: the success page when the order is paid, otherwise the retry page. */
    private function finish(VerificationResult $result, string $outcome): RedirectResponse|Response
    {
        $orderId = $result->transaction?->payment?->order_id;
        $order = $orderId !== null ? Order::query()->find($orderId) : null;

        if ($order === null) {
            return response(__('payment::payment.page.not_verified'), 400, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        if ($order->payment_status === PaymentStatus::Paid) {
            return redirect()->route('shop.order.success', $order->tracking_token, 303);
        }

        return redirect()->route('shop.payment.show', ['token' => $order->tracking_token, 'result' => $outcome], 303);
    }
}
