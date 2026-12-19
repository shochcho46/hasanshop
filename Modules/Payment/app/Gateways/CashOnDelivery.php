<?php

namespace Modules\Payment\Gateways;

use Illuminate\Http\Request;
use Modules\Order\Models\Order;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Models\Payment;
use Modules\Payment\Support\InlineResult;
use Modules\Payment\Support\RedirectResult;
use Modules\Payment\Support\VerificationResult;

/**
 * Cash on delivery: always configured; offered when checkout.cod_enabled is on. Money is recorded by
 * an admin through PaymentService::recordCollection(), never by a callback.
 */
class CashOnDelivery implements PaymentGateway
{
    public const ID = 'cod';

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return __('payment::payment.methods.cod');
    }

    public function isConfigured(): bool
    {
        return true;
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function initiate(Order $order, Payment $payment): RedirectResult|InlineResult
    {
        return new InlineResult(__('payment::payment.messages.cod_inline'));
    }

    public function verify(array $callbackData): VerificationResult
    {
        return VerificationResult::failed(VerificationResult::INVALID, 'Cash on delivery has no gateway callbacks.');
    }

    public function handleIpn(Request $request): VerificationResult
    {
        return $this->verify($request->all());
    }
}
