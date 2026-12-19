<?php

namespace Modules\Payment\Contracts;

use Illuminate\Http\Request;
use Modules\Order\Models\Order;
use Modules\Payment\Exceptions\PaymentInitiationFailed;
use Modules\Payment\Models\Payment;
use Modules\Payment\Support\InlineResult;
use Modules\Payment\Support\RedirectResult;
use Modules\Payment\Support\VerificationResult;

/**
 * A payment driver (COD, SSLCommerz, later bKash / Nagad). Register new drivers with
 * PaymentGatewayManager::extend().
 *
 * Rules for online drivers: a payment is accepted only after the gateway's own server-side
 * validation API confirms it. A posted "status" from the browser is never trusted.
 */
interface PaymentGateway
{
    /** Stable driver id stored in payments.method / payment_transactions.gateway. */
    public function id(): string;

    public function label(): string;

    /** True when the credentials this driver needs are saved. */
    public function isConfigured(): bool;

    /** True for drivers that take the money through an external gateway. */
    public function isOnline(): bool;

    /**
     * Start a payment for the order. Online drivers create a pending PaymentTransaction and return
     * the gateway URL to send the customer to.
     *
     * @throws PaymentInitiationFailed
     */
    public function initiate(Order $order, Payment $payment): RedirectResult|InlineResult;

    /** Re-verify a callback with the gateway's validation API. Never trusts posted status fields. */
    public function verify(array $callbackData): VerificationResult;

    /** Instant Payment Notification (server-to-server); verified the same way as verify(). */
    public function handleIpn(Request $request): VerificationResult;
}
