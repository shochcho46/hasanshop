<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Courier\Contracts\Capabilities\BulkBooking;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Http\Controllers\Admin\Concerns\InteractsWithCourierAccount;
use Modules\Courier\Http\Requests\BulkBookingRequest;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Services\ShipmentService;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

/** Book many confirmed orders with one courier request. */
class BulkBookingController extends Controller
{
    use InteractsWithCourierAccount;

    public const LIST_LIMIT = 500;

    public function __construct(
        private readonly CourierManager $couriers,
        private readonly ShipmentService $shipments,
    ) {}

    public function index(Request $request): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, BulkBooking::class);

        $orders = Order::query()
            ->where('status', OrderStatus::Confirmed->value)
            ->whereNotIn('id', CourierShipment::query()
                ->whereIn('status', [ShipmentStatus::Booked->value, ShipmentStatus::Manual->value, ShipmentStatus::Booking->value, ShipmentStatus::Cancelled->value])
                ->select('order_id'))
            ->orderBy('confirmed_at')
            ->orderBy('id')
            ->limit(self::LIST_LIMIT)
            ->get(['id', 'order_number', 'customer_name', 'customer_phone', 'customer_address', 'grand_total', 'paid_amount', 'created_at']);

        return view('courier::admin.bulk.index', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'orders' => $orders,
            'outstanding' => $orders->mapWithKeys(fn (Order $o) => [$o->id => $this->shipments->outstanding($o)->toDecimal()]),
            'limit' => $provider->bulkLimit(),
            'ready' => $provider->isEnabled() && $provider->isConfigured(),
        ]);
    }

    public function store(BulkBookingRequest $request): RedirectResponse
    {
        $account = $this->account($request, $this->couriers);
        $this->capable($this->couriers, $account, BulkBooking::class);

        $orders = Order::query()->whereIn('id', $request->orderIds())->orderBy('id')->get();

        try {
            $result = $this->shipments->bulkBook($orders, $account, $request->user('admin'), $request->boolean('mark_shipped'));
        } catch (CourierException $e) {
            return back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        return redirect()->route('admin.courier.bulk.index', $this->accountQuery($account))
            ->with('courier_bulk_result', [
                'booked' => collect($result->booked)->map(fn (CourierShipment $s) => ['invoice' => $s->invoice, 'consignment' => $s->consignment_id, 'tracking' => $s->tracking_code])->all(),
                'failed' => $result->failed,
                'skipped' => $result->skipped,
            ])
            ->with([
                'message' => __('courier::accounts.flash.bulk_done', ['booked' => $result->bookedCount(), 'failed' => count($result->failed), 'skipped' => count($result->skipped)]),
                'alert-type' => $result->failed === [] && $result->skipped === [] ? 'success' : 'warning',
            ]);
    }
}
