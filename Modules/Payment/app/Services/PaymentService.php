<?php

namespace Modules\Payment\Services;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use Modules\Order\Support\Actor;
use Modules\Payment\Enums\PaymentRecordStatus;
use Modules\Payment\Enums\TransactionStatus;
use Modules\Payment\Events\PaymentRecorded;
use Modules\Payment\Events\PaymentRefunded;
use Modules\Payment\Exceptions\PaymentInitiationFailed;
use Modules\Payment\Exceptions\PaymentNotAllowed;
use Modules\Payment\Gateways\CashOnDelivery;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentTransaction;
use Modules\Payment\Support\InlineResult;
use Modules\Payment\Support\RedirectResult;
use Modules\Payment\Support\VerificationResult;

/**
 * Every payment write goes through here. It owns payments / payment_transactions and the payment
 * columns of orders (paid_amount, payment_status, and payment_method when switching to COD).
 *
 * - COD: orders start unpaid; an admin records collections (partial or full). Delivered ≠ paid.
 * - Online: the order stays pending with payment_status pending until the gateway's validation API
 *   confirms the payment; it is then recorded exactly once (unique transaction id + row locks).
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayManager $gateways,
        private readonly OrderService $orders,
    ) {}

    /** grand_total − paid_amount, never below zero. */
    public function outstanding(Order $order): Money
    {
        $balance = Money::of((string) $order->grand_total)->subtract(Money::of((string) $order->paid_amount));

        return $balance->isNegative() ? Money::zero() : $balance;
    }

    /** An online order that is still waiting for its payment (and not cancelled). */
    public function canPayOnline(Order $order): bool
    {
        return $order->payment_method === PaymentMethod::Online->value
            && $order->status === OrderStatus::Pending
            && $order->payment_status === PaymentStatus::Pending;
    }

    public function canSwitchToCod(Order $order): bool
    {
        return $this->canPayOnline($order)
            && Money::of((string) $order->paid_amount)->isZero()
            && $this->gateways->isAvailable(PaymentMethod::Cod->value);
    }

    /**
     * Start (or retry) the payment for an order. Online orders get a new gateway transaction and a
     * redirect URL; COD returns an inline message.
     *
     * @throws PaymentNotAllowed when the order cannot be paid online any more
     * @throws PaymentInitiationFailed when the gateway is unavailable or rejects the session
     */
    public function initiate(Order $order): RedirectResult|InlineResult
    {
        $order->refresh();

        if ($order->isCod()) {
            return $this->gateways->gateway(CashOnDelivery::ID)->initiate($order, new Payment(['order_id' => $order->id]));
        }

        if (! $this->canPayOnline($order)) {
            throw new PaymentNotAllowed(__('payment::payment.messages.cannot_pay_online'));
        }

        $gateway = $this->gateways->onlineGateway();

        if ($gateway === null) {
            throw new PaymentInitiationFailed(__('payment::payment.messages.online_unavailable'));
        }

        $payment = $this->ensurePendingPayment($order, $gateway->id());

        return $gateway->initiate($order, $payment);
    }

    /**
     * The order's pending online payment row (created when the order is placed, or on first use).
     * Its method and amount follow the current gateway and grand_total.
     */
    public function ensurePendingPayment(Order $order, ?string $gatewayId = null): Payment
    {
        return DB::transaction(function () use ($order, $gatewayId) {
            $locked = $this->orders->lock($order);

            if ($locked->payment_method !== PaymentMethod::Online->value) {
                throw new PaymentNotAllowed(__('payment::payment.messages.not_online_order'));
            }

            $gatewayId ??= $this->gateways->selectedOnlineGateway()?->id() ?? PaymentMethod::Online->value;
            $amount = Money::of((string) $locked->grand_total)->toDecimal();

            $payment = Payment::query()
                ->where('order_id', $locked->id)
                ->where('status', PaymentRecordStatus::Pending->value)
                ->latest('id')
                ->first();

            if ($payment === null) {
                return Payment::create([
                    'order_id' => $locked->id,
                    'method' => $gatewayId,
                    'amount' => $amount,
                    'status' => PaymentRecordStatus::Pending,
                ]);
            }

            $payment->fill(['method' => $gatewayId, 'amount' => $amount]);
            if ($payment->isDirty()) {
                $payment->save();
            }

            return $payment;
        });
    }

    /** Success / fail / cancel callback from a gateway: always re-verified server-side. */
    public function handleCallback(string $gatewayId, array $data): VerificationResult
    {
        return $this->apply($this->gateways->gateway($gatewayId)->verify($data));
    }

    public function handleIpn(string $gatewayId, Request $request): VerificationResult
    {
        return $this->apply($this->gateways->gateway($gatewayId)->handleIpn($request));
    }

    /**
     * Record a verified gateway payment exactly once: the transaction, payment and order rows are
     * locked and the transaction must still be pending.
     */
    public function apply(VerificationResult $result): VerificationResult
    {
        if (! $result->isValid()) {
            $this->recordRejection($result);

            return $result;
        }

        return DB::transaction(function () use ($result) {
            /** @var PaymentTransaction $transaction */
            $transaction = PaymentTransaction::query()->whereKey($result->transaction->id)->lockForUpdate()->firstOrFail();

            if ($transaction->status !== TransactionStatus::Pending) {
                return VerificationResult::failed(VerificationResult::ALREADY_PROCESSED, 'This payment was already processed.', $transaction);
            }

            /** @var Payment $payment */
            $payment = Payment::query()->whereKey($transaction->payment_id)->lockForUpdate()->firstOrFail();
            $order = Order::withTrashed()->whereKey($payment->order_id)->lockForUpdate()->firstOrFail();
            $grandTotal = Money::of((string) $order->grand_total);

            $problem = match (true) {
                $order->status === OrderStatus::Cancelled => 'the order was cancelled',
                $order->payment_status === PaymentStatus::Paid => 'the order is already paid',
                $payment->status !== PaymentRecordStatus::Pending => 'the payment is no longer pending',
                ! $result->amount->equals($grandTotal) => 'the amount does not match the order total',
                default => null,
            };

            if ($problem !== null) {
                $transaction->update([
                    'status' => TransactionStatus::Rejected,
                    'val_id' => $result->valId,
                    'response_payload' => $result->response,
                ]);
                Log::warning('Verified gateway payment could not be applied; refund or review it manually.', [
                    'order' => $order->order_number, 'tran_id' => $transaction->transaction_id, 'reason' => $problem,
                ]);

                return VerificationResult::failed(VerificationResult::INVALID, 'The payment could not be applied: '.$problem.'.', $transaction, $result->response);
            }

            $transaction->update([
                'status' => TransactionStatus::Verified,
                'val_id' => $result->valId,
                'response_payload' => $result->response,
                'verified_at' => now(),
            ]);

            $payment->update([
                'status' => PaymentRecordStatus::Completed,
                'amount' => $result->amount->toDecimal(),
                'paid_at' => now(),
                'reference' => $result->reference,
            ]);

            $this->applyPaidAmount($order, Money::of((string) $order->paid_amount)->add($result->amount));
            $this->orders->recordHistory($order, $order->status, $order->status, Actor::payment(), 'Online payment received.', [
                'type' => 'payment', 'action' => 'online_payment', 'gateway' => $transaction->gateway,
                'amount' => $result->amount->toDecimal(), 'transaction_id' => $transaction->transaction_id,
            ]);

            PaymentRecorded::dispatch($payment, $order);

            return $result;
        });
    }

    /**
     * Admin records cash collected for an order (partial or full).
     *
     * @throws ValidationException (422) for a non-positive amount, an amount above the outstanding
     *                                   balance, a future date or a cancelled order
     */
    public function recordCollection(Order $order, Money $amount, Carbon $date, Admin $admin, ?string $note = null): Payment
    {
        if (! $amount->isPositive()) {
            throw ValidationException::withMessages(['amount' => __('payment::payment.messages.amount_positive')]);
        }

        if ($date->isAfter(now()->endOfDay())) {
            throw ValidationException::withMessages(['paid_at' => __('payment::payment.messages.date_future')]);
        }

        return DB::transaction(function () use ($order, $amount, $date, $admin, $note) {
            $locked = $this->orders->lock($order);

            if ($locked->status === OrderStatus::Cancelled) {
                throw ValidationException::withMessages(['amount' => __('payment::payment.messages.order_cancelled')]);
            }

            $outstanding = $this->outstanding($locked);

            if ($amount->greaterThan($outstanding)) {
                throw ValidationException::withMessages([
                    'amount' => __('payment::payment.messages.over_outstanding', ['amount' => bn_digits($outstanding->format())]),
                ]);
            }

            $note = $note !== null && trim($note) !== '' ? trim($note) : null;

            $payment = Payment::create([
                'order_id' => $locked->id,
                'method' => $locked->isCod() ? CashOnDelivery::ID : 'manual',
                'amount' => $amount->toDecimal(),
                'status' => PaymentRecordStatus::Completed,
                'paid_at' => $date,
                'collected_by_admin_id' => $admin->id,
                'note' => $note,
            ]);

            $this->applyPaidAmount($locked, Money::of((string) $locked->paid_amount)->add($amount));
            $this->orders->recordHistory($locked, $locked->status, $locked->status, Actor::admin($admin), $note, [
                'type' => 'payment', 'action' => 'collection', 'amount' => $amount->toDecimal(),
                'paid_at' => $date->toDateString(), 'payment_id' => $payment->id,
            ]);

            $order->setRawAttributes($locked->getAttributes(), true);

            PaymentRecorded::dispatch($payment, $locked);

            return $payment;
        });
    }

    /**
     * Mark a completed payment as refunded (the money is returned outside the system). The order's
     * paid amount and payment status are recalculated.
     */
    public function markRefunded(Payment $payment, Admin $admin, ?string $note = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $note) {
            /** @var Payment $locked */
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PaymentRecordStatus::Completed) {
                throw new PaymentNotAllowed(__('payment::payment.messages.refund_only_completed'));
            }

            $order = Order::withTrashed()->whereKey($locked->order_id)->lockForUpdate()->firstOrFail();
            $note = $note !== null && trim($note) !== '' ? trim($note) : null;

            $locked->update([
                'status' => PaymentRecordStatus::Refunded,
                'note' => trim(implode(' | ', array_filter([$locked->note, $note ? 'Refund: '.$note : 'Refunded']))) ?: null,
            ]);

            $paid = Money::of((string) $order->paid_amount)->subtract($locked->money());
            $this->applyPaidAmount($order, $paid->isNegative() ? Money::zero() : $paid, refunded: true);
            $this->orders->recordHistory($order, $order->status, $order->status, Actor::admin($admin), $note, [
                'type' => 'payment', 'action' => 'refund', 'amount' => $locked->money()->toDecimal(), 'payment_id' => $locked->id,
            ]);

            $payment->setRawAttributes($locked->getAttributes(), true);

            PaymentRefunded::dispatch($locked, $order);

            return $locked;
        });
    }

    /** Pending payments of the order become failed (order cancelled, customer switched to COD). */
    public function failPendingPayments(Order $order, string $reason): int
    {
        return Payment::query()
            ->where('order_id', $order->id)
            ->where('status', PaymentRecordStatus::Pending->value)
            ->update(['status' => PaymentRecordStatus::Failed->value, 'note' => mb_substr($reason, 0, 500), 'updated_at' => now()]);
    }

    /**
     * The customer gives up on the online payment and pays cash on delivery instead.
     *
     * @throws PaymentNotAllowed
     */
    public function switchToCod(Order $order): Order
    {
        if (! $this->gateways->isAvailable(PaymentMethod::Cod->value)) {
            throw new PaymentNotAllowed(__('payment::payment.messages.cod_unavailable'));
        }

        return DB::transaction(function () use ($order) {
            $locked = $this->orders->lock($order);

            if (! $this->canPayOnline($locked) || ! Money::of((string) $locked->paid_amount)->isZero()) {
                throw new PaymentNotAllowed(__('payment::payment.messages.method_locked'));
            }

            $this->failPendingPayments($locked, 'Customer switched to cash on delivery.');

            $locked->payment_method = PaymentMethod::Cod->value;
            $locked->payment_status = PaymentStatus::Unpaid;
            $locked->save();

            $actor = $locked->customer_id !== null && $locked->customer !== null ? Actor::customer($locked->customer) : Actor::guest();
            $this->orders->recordHistory($locked, $locked->status, $locked->status, $actor, 'Payment method changed to cash on delivery.', [
                'type' => 'payment', 'action' => 'switch_to_cod', 'from_method' => PaymentMethod::Online->value,
            ]);

            return $locked;
        });
    }

    /** Payment status from what was collected: unpaid / partially paid / paid (refunded when it drops to zero after a refund). */
    public function deriveStatus(Money $paid, Money $grandTotal, bool $refunded = false): PaymentStatus
    {
        return match (true) {
            $paid->isZero() => $refunded ? PaymentStatus::Refunded : PaymentStatus::Unpaid,
            $paid->greaterThanOrEqual($grandTotal) => PaymentStatus::Paid,
            default => PaymentStatus::PartiallyPaid,
        };
    }

    private function applyPaidAmount(Order $locked, Money $paid, bool $refunded = false): void
    {
        $locked->paid_amount = $paid->toDecimal();
        $locked->payment_status = $this->deriveStatus($paid, Money::of((string) $locked->grand_total), $refunded);
        $locked->save();
    }

    /** Keep the gateway's answer for review; a verified-but-unacceptable payment is marked rejected. */
    private function recordRejection(VerificationResult $result): void
    {
        $transaction = $result->transaction;

        if ($transaction === null || $result->response === [] || $transaction->status !== TransactionStatus::Pending) {
            if (! in_array($result->status, [VerificationResult::ALREADY_PROCESSED], true)) {
                Log::info('Gateway callback rejected', ['status' => $result->status, 'tran_id' => $transaction?->transaction_id]);
            }

            return;
        }

        $reject = in_array($result->status, [VerificationResult::AMOUNT_MISMATCH, VerificationResult::CURRENCY_MISMATCH], true);

        DB::transaction(function () use ($transaction, $result, $reject) {
            $locked = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->first();

            if ($locked === null || $locked->status !== TransactionStatus::Pending) {
                return;
            }

            $locked->update(array_filter([
                'response_payload' => $result->response,
                'status' => $reject ? TransactionStatus::Rejected : null,
            ], fn ($v) => $v !== null));
        });

        Log::warning('Gateway payment not accepted', ['status' => $result->status, 'tran_id' => $transaction->transaction_id]);
    }
}
