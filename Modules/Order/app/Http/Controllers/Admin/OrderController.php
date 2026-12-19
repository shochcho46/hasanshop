<?php

namespace Modules\Order\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;
use Modules\Courier\Models\CourierShipment;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Http\Requests\Admin\OrderIndexRequest;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderStatusHistory;
use Modules\Order\Services\AdminOrderQuery;
use Modules\Order\Support\Actor;
use Modules\Payment\Models\Payment;
use Modules\Payment\Services\PaymentService;
use Modules\Setting\Services\SettingService;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin order list, detail page, CSV export and print views (phase 08).
 * Status changes live in OrderStatusController and go through OrderStateMachine only.
 */
class OrderController extends Controller
{
    public function __construct(private readonly AdminOrderQuery $query) {}

    /** admin/orders: status tabs, search, filters; 25 per page; every filter stays in the query string. */
    public function index(OrderIndexRequest $request): View
    {
        $filters = collect($request->validated())->except('ids')->filter(fn ($v) => $v !== null && $v !== '')->all();

        $orders = $this->query->build($filters)
            ->withCount('items')
            ->latest('created_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('order::admin.index', [
            'orders' => $orders,
            'filters' => $filters,
            'counts' => $this->query->statusCounts($filters),
            'shipments' => $this->shipmentsFor($orders->getCollection()->modelKeys()),
            'statuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::options(),
            'paymentMethods' => $this->paymentMethodOptions(),
        ]);
    }

    /** admin/orders/{order}: items, totals, customer, payment, courier, notes and the timeline. */
    public function show(Order $order): View
    {
        $order->load(['items.product.media', 'histories', 'notes.admin', 'customer']);

        $payments = class_exists(Payment::class)
            ? Payment::query()->where('order_id', $order->id)->with('collectedBy:id,name')->latest('id')->get()
            : collect();

        $outstanding = class_exists(PaymentService::class)
            ? app(PaymentService::class)->outstanding($order)
            : Money::of((string) $order->grand_total)->subtract((string) $order->paid_amount)->max(Money::zero());

        return view('order::admin.show', [
            'order' => $order,
            'payments' => $payments,
            'outstanding' => $outstanding,
            'actors' => $this->actorNames($order->histories),
            'restorableUnits' => (int) $order->items->whereNotNull('product_id')->sum('quantity'),
            'courierPanel' => view()->exists('courier::admin.partials.order-panel'),
            'collectModal' => view()->exists('payment::admin.partials.collect-modal') && Route::has('admin.payments.collect'),
        ]);
    }

    /** GET admin/orders/export: CSV of the filtered list, or of the selected rows (ids[]), streamed in chunks. */
    public function export(OrderIndexRequest $request): StreamedResponse
    {
        $filters = $request->validated();
        $query = $this->query->build($filters)->withCount('items');
        $filename = 'orders-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ৳ and Bangla names correctly

            // Headers follow the admin's language; the values keep English digits (CSV is data, docs/ai/I18N.md §4).
            fputcsv($out, array_values(__('order::admin.csv')));

            $query->chunkById(500, function (Collection $orders) use ($out) {
                $shipments = $this->shipmentsFor($orders->modelKeys());

                foreach ($orders as $order) {
                    $shipment = $shipments->get($order->id);

                    fputcsv($out, array_map(fn (mixed $value): string => $this->csvCell($value), [
                        $order->order_number,
                        $order->created_at?->format('Y-m-d H:i'),
                        $order->customer_name,
                        $order->customer_phone,
                        $order->customer_address,
                        $order->zoneLabel() ?? '',
                        $order->items_count,
                        Money::of((string) $order->subtotal)->toDecimal(),
                        Money::of((string) $order->discount_total)->toDecimal(),
                        Money::of((string) $order->delivery_fee)->toDecimal(),
                        Money::of((string) $order->grand_total)->toDecimal(),
                        Money::of((string) $order->paid_amount)->toDecimal(),
                        $order->paymentMethodLabel(),
                        $order->payment_status->label(),
                        $order->status->label(),
                        $shipment?->tracking_code ?? '',
                        $shipment?->courier_status ? $shipment->courierStatusLabel() : '',
                    ]));
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Printable A4 invoice (no admin chrome). */
    public function invoice(Order $order): View
    {
        $order->load('items');

        return view('order::admin.print.invoice', ['order' => $order, 'store' => $this->store()]);
    }

    /** Printable packing slip: items and quantities, the address, no prices. */
    public function packingSlip(Order $order): View
    {
        $order->load('items');

        return view('order::admin.print.packing-slip', ['order' => $order, 'store' => $this->store()]);
    }

    /**
     * Latest courier shipment per order (keyed by order id). Empty when the Courier module is absent.
     *
     * @param  array<int, int>  $orderIds
     * @return Collection<int, CourierShipment>
     */
    private function shipmentsFor(array $orderIds): Collection
    {
        if ($orderIds === [] || ! class_exists(CourierShipment::class)) {
            return collect();
        }

        return CourierShipment::query()
            ->whereIn('order_id', $orderIds)
            ->orderBy('id')
            ->get()
            ->keyBy('order_id');
    }

    /** @return array<string, string> */
    private function paymentMethodOptions(): array
    {
        $options = [];
        foreach (PaymentMethod::cases() as $method) {
            $options[$method->value] = $method->label();
        }

        foreach (Order::query()->distinct()->orderBy('payment_method')->pluck('payment_method') as $method) {
            $options[$method] ??= PaymentMethod::labelFor($method);
        }

        return $options;
    }

    /**
     * Display names for the history actors ("Admin: Karim", "Customer: Rahim", "System"...).
     *
     * @param  Collection<int, OrderStatusHistory>  $histories
     * @return array<string, string> keyed by "type:id"
     */
    private function actorNames(Collection $histories): array
    {
        $adminIds = $histories->where('changed_by_type', Actor::ADMIN)->pluck('changed_by_id')->filter()->unique()->all();
        $customerIds = $histories->where('changed_by_type', Actor::CUSTOMER)->pluck('changed_by_id')->filter()->unique()->all();

        $admins = $adminIds ? Admin::query()->whereKey($adminIds)->pluck('name', 'id') : collect();
        $customers = $customerIds ? User::query()->whereKey($customerIds)->pluck('name', 'id') : collect();

        $names = [];
        foreach ($histories as $history) {
            $key = $history->changed_by_type.':'.$history->changed_by_id;
            $names[$key] = match ($history->changed_by_type) {
                Actor::ADMIN => $admins[$history->changed_by_id] ?? __('order::admin.actor_admin', ['id' => $history->changed_by_id]),
                Actor::CUSTOMER => __('order::admin.actor_customer', ['name' => $customers[$history->changed_by_id] ?? '#'.$history->changed_by_id]),
                Actor::GUEST => __('order::admin.actor_guest'),
                Actor::COURIER => __('order::admin.actor_courier'),
                Actor::PAYMENT => __('order::admin.actor_payment'),
                default => __('order::admin.actor_system'),
            };
        }

        return $names;
    }

    /** @return array<string, mixed> */
    private function store(): array
    {
        return app(SettingService::class)->publicSettings()['store'];
    }

    /** Neutralise spreadsheet formulas (CSV injection) in user-entered text. */
    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }
}
