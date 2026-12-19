<?php

namespace Modules\Payment\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Order\Models\Order;
use Modules\Payment\Enums\PaymentRecordStatus;
use Modules\Payment\Exceptions\PaymentNotAllowed;
use Modules\Payment\Http\Requests\PaymentIndexRequest;
use Modules\Payment\Http\Requests\RecordCollectionRequest;
use Modules\Payment\Http\Requests\RefundPaymentRequest;
use Modules\Payment\Models\Payment;
use Modules\Payment\Services\PaymentService;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    /** admin/payments: filter by method, status, date range (paid date, else created date) and order number. */
    public function index(PaymentIndexRequest $request): View
    {
        $filters = $request->validated();
        $base = $this->filtered($filters);

        $sum = fn (PaymentRecordStatus $status): Money => Money::ofPaisa((int) round((float) (clone $base)
            ->where('status', $status->value)
            ->sum(DB::raw('ROUND(amount * 100)'))));

        $totals = [
            'completed' => $sum(PaymentRecordStatus::Completed),
            'refunded' => $sum(PaymentRecordStatus::Refunded),
            'pending' => $sum(PaymentRecordStatus::Pending),
            'count' => (clone $base)->count(),
        ];

        $payments = $base->with(['order:id,order_number,customer_name,grand_total,payment_status', 'collectedBy:id,name'])
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $methods = Payment::query()->distinct()->orderBy('method')->pluck('method')
            ->mapWithKeys(fn (string $m) => [$m => Payment::labelFor($m)])
            ->union(Payment::methodLabels())
            ->all();

        return view('payment::admin.index', [
            'payments' => $payments,
            'filters' => $filters,
            'totals' => $totals,
            'methods' => $methods,
            'statuses' => PaymentRecordStatus::options(),
        ]);
    }

    /** POST admin/payments/orders/{order}/collect: record a COD (or manual) collection. */
    public function collect(RecordCollectionRequest $request, Order $order): RedirectResponse|JsonResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        try {
            $payment = $this->payments->recordCollection(
                $order,
                Money::of($request->validated('amount')),
                Carbon::parse($request->validated('paid_at'))->setTimeFrom(now()),
                $admin,
                $request->validated('note'),
            );
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                throw $e;
            }

            return back()->withErrors($e->errors(), 'collectPayment')->withInput()
                ->with(['message' => collect($e->errors())->flatten()->first(), 'alert-type' => 'error']);
        }

        $order->refresh();
        $message = __('payment::payment.admin.recorded', ['amount' => money($payment->amount), 'status' => mb_strtolower($order->payment_status->label())]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'payment_id' => $payment->id,
                    'amount' => $payment->money()->toDecimal(),
                    'paid_amount' => Money::of((string) $order->paid_amount)->toDecimal(),
                    'outstanding' => $this->payments->outstanding($order)->toDecimal(),
                    'payment_status' => $order->payment_status->value,
                ],
            ], 201);
        }

        return back()->with(['message' => $message, 'alert-type' => 'success']);
    }

    /** POST admin/payments/{payment}/refund: mark a completed payment refunded (money returned outside the system). */
    public function refund(RefundPaymentRequest $request, Payment $payment): RedirectResponse
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        try {
            $this->payments->markRefunded($payment, $admin, $request->validated('note'));
        } catch (PaymentNotAllowed $e) {
            return back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        return back()->with(['message' => __('payment::payment.admin.refunded_done'), 'alert-type' => 'success']);
    }

    /** @param  array<string, mixed>  $filters */
    private function filtered(array $filters): Builder
    {
        $query = Payment::query();

        if (! empty($filters['method'])) {
            $query->where('method', $filters['method']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $term = strtoupper(trim($filters['q']));
            $query->whereHas('order', fn (Builder $q) => $q->where('order_number', 'like', '%'.addcslashes($term, '%_\\').'%'));
        }

        $from = ! empty($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : null;
        $to = ! empty($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : null;

        if ($from !== null || $to !== null) {
            $query->where(function (Builder $q) use ($from, $to) {
                $q->where(function (Builder $paid) use ($from, $to) {
                    $paid->whereNotNull('paid_at');
                    $from && $paid->where('paid_at', '>=', $from);
                    $to && $paid->where('paid_at', '<=', $to);
                })->orWhere(function (Builder $created) use ($from, $to) {
                    $created->whereNull('paid_at');
                    $from && $created->where('created_at', '>=', $from);
                    $to && $created->where('created_at', '<=', $to);
                });
            });
        }

        return $query;
    }
}
