<?php

namespace Modules\Order\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\DeliveryFeeChangeNotAllowed;
use Modules\Order\Exceptions\InvalidOrderTransition;
use Modules\Order\Http\Requests\Admin\CancelOrderRequest;
use Modules\Order\Http\Requests\Admin\ConfirmOrderRequest;
use Modules\Order\Http\Requests\Admin\DeliverOrderRequest;
use Modules\Order\Http\Requests\Admin\ReturnOrderRequest;
use Modules\Order\Http\Requests\Admin\ShipOrderRequest;
use Modules\Order\Http\Requests\Admin\UpdateDeliveryFeeRequest;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Payment\Services\PaymentService;

/**
 * Admin status actions (phase 08). Every change goes through OrderStateMachine, which locks the row and
 * rejects transitions outside allowedTransitions(); an invalid one comes back as a toastr error.
 */
class OrderStatusController extends Controller
{
    public function __construct(
        private readonly OrderStateMachine $stateMachine,
        private readonly OrderService $orders,
    ) {}

    /** Confirm, optionally overriding the delivery fee (grand_total is recomputed server-side). */
    public function confirm(ConfirmOrderRequest $request, Order $order): RedirectResponse
    {
        $note = $request->validated('note');

        return $this->attempt($request, function () use ($request, $order, $note) {
            $this->stateMachine->transition($order, OrderStatus::Confirmed, $this->actor($request), $note, [
                'delivery_fee' => Money::of($request->validated('delivery_fee')),
                'fee_reason' => $note,
            ]);

            return __('order::admin.confirmed_msg', ['number' => $order->order_number, 'total' => money($order->grand_total)]);
        });
    }

    public function ship(ShipOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->attempt($request, function () use ($request, $order) {
            $this->stateMachine->transition($order, OrderStatus::Shipped, $this->actor($request), $request->validated('note'));

            return __('order::admin.shipped_msg', ['number' => $order->order_number]);
        });
    }

    /**
     * Mark delivered. With "Cash collected" the COD payment is recorded in the same transaction through
     * PaymentService::recordCollection(), so a rejected amount leaves the order unchanged. Delivered never
     * implies paid on its own.
     */
    public function deliver(DeliverOrderRequest $request, Order $order): RedirectResponse
    {
        $collect = $request->wantsCollection();

        if ($collect && (! class_exists(PaymentService::class) || ! $request->user('admin')->can('payments.collect'))) {
            return back()->with(['message' => __('order::admin.no_payment_permission'), 'alert-type' => 'error']);
        }

        return $this->attempt($request, function () use ($request, $order, $collect) {
            DB::transaction(function () use ($request, $order, $collect) {
                $this->stateMachine->transition($order, OrderStatus::Delivered, $this->actor($request), $request->validated('note'));

                if ($collect) {
                    app(PaymentService::class)->recordCollection(
                        $order,
                        Money::of($request->validated('amount')),
                        Carbon::parse($request->validated('paid_at'))->setTimeFrom(now()),
                        $this->admin($request),
                        'Collected on delivery',
                    );
                }
            });

            $order->refresh();

            return $collect
                ? __('order::admin.delivered_collected_msg', ['number' => $order->order_number, 'amount' => money($order->paid_amount)])
                : __('order::admin.delivered_msg', ['number' => $order->order_number, 'status' => mb_strtolower($order->payment_status->label())]);
        });
    }

    /** Cancel: stock is restored once by the state machine (cancel_restore). */
    public function cancel(CancelOrderRequest $request, Order $order): RedirectResponse
    {
        return $this->attempt($request, function () use ($request, $order) {
            $this->stateMachine->transition($order, OrderStatus::Cancelled, $this->actor($request), $request->validated('reason'));

            return __($order->hasRestoredStock() ? 'order::admin.cancelled_restored_msg' : 'order::admin.cancelled_msg', ['number' => $order->order_number]);
        });
    }

    /** Return: restocks only when the admin ticks "Restock items" (return_restock). */
    public function markReturned(ReturnOrderRequest $request, Order $order): RedirectResponse
    {
        $restock = $request->boolean('restock');

        return $this->attempt($request, function () use ($request, $order, $restock) {
            $this->stateMachine->transition($order, OrderStatus::Returned, $this->actor($request), $request->validated('reason'), [
                'restock' => $restock,
            ]);

            return __($restock ? 'order::admin.returned_restocked_msg' : 'order::admin.returned_msg', ['number' => $order->order_number]);
        });
    }

    /** Edit the delivery fee while the order is pending or confirmed. */
    public function deliveryFee(UpdateDeliveryFeeRequest $request, Order $order): RedirectResponse
    {
        return $this->attempt($request, function () use ($request, $order) {
            $old = money($order->delivery_fee);
            $this->orders->updateDeliveryFee($order, Money::of($request->validated('delivery_fee')), $this->actor($request), $request->validated('reason'));

            return __('order::admin.fee_changed_msg', ['old' => $old, 'new' => money($order->delivery_fee), 'total' => money($order->grand_total)]);
        });
    }

    /**
     * Run an action and turn domain errors into a toastr error flash (nothing was changed: every action is
     * transactional).
     *
     * @param  callable(): string  $action  returns the success message
     */
    private function attempt(Request $request, callable $action): RedirectResponse
    {
        try {
            $message = $action();
        } catch (InvalidOrderTransition|DeliveryFeeChangeNotAllowed $e) {
            return back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        } catch (InvalidArgumentException $e) {
            return back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors(), 'orderAction')->withInput()
                ->with(['message' => collect($e->errors())->flatten()->first(), 'alert-type' => 'error']);
        }

        return back()->with(['message' => $message, 'alert-type' => 'success']);
    }

    private function admin(Request $request): Admin
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        return $admin;
    }

    private function actor(Request $request): Actor
    {
        return Actor::admin($this->admin($request));
    }
}
