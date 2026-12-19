<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Http\Requests\BookShipmentRequest;
use Modules\Courier\Http\Requests\ManualShipmentRequest;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\ShipmentService;
use Modules\Order\Models\Order;

/** The order panel's actions: send to Steadfast, retry, manual entry. */
class OrderShipmentController extends Controller
{
    public function __construct(private readonly ShipmentService $shipments) {}

    public function book(BookShipmentRequest $request, Order $order): RedirectResponse
    {
        try {
            $shipment = $this->shipments->book($order, $request->user('admin'), $request->overrides(), null, $request->account());
        } catch (CourierException $e) {
            return back()->withInput()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        } catch (ValidationException $e) {
            throw $e->errorBag('courier'); // e.g. the order address is longer than the courier accepts
        }

        return back()->with($this->outcome($shipment));
    }

    public function retry(Request $request, Order $order): RedirectResponse
    {
        $shipment = CourierShipment::query()->where('order_id', $order->id)->where('provider', CourierShipment::STEADFAST)->first();

        if ($shipment === null) {
            return back()->with(['message' => __('courier::courier.flash.no_booking'), 'alert-type' => 'error']);
        }

        try {
            $shipment = $this->shipments->retry($shipment, $request->user('admin'));
        } catch (ValidationException $e) {
            return back()->with(['message' => __('courier::courier.flash.saved_details_invalid', ['error' => $e->validator->errors()->first()]), 'alert-type' => 'error']);
        } catch (CourierException $e) {
            return back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        return back()->with($this->outcome($shipment));
    }

    public function manual(ManualShipmentRequest $request, Order $order): RedirectResponse
    {
        try {
            $shipment = $this->shipments->manual($order, $request->entry(), $request->user('admin'), null, $request->account());
        } catch (CourierException $e) {
            return back()->withInput()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        return back()->with(['message' => __('courier::courier.flash.manual_saved', ['consignment' => $shipment->consignment_id]), 'alert-type' => 'success']);
    }

    /** @return array{message: string, alert-type: string} */
    private function outcome(CourierShipment $shipment): array
    {
        return match ($shipment->status) {
            ShipmentStatus::Booked => ['message' => __('courier::courier.flash.booked', ['consignment' => $shipment->consignment_id, 'tracking' => $shipment->tracking_code]), 'alert-type' => 'success'],
            ShipmentStatus::Manual => ['message' => __('courier::courier.flash.already_has', ['consignment' => $shipment->consignment_id]), 'alert-type' => 'info'],
            ShipmentStatus::Failed => ['message' => __('courier::courier.flash.booking_failed', ['error' => $shipment->last_error]), 'alert-type' => 'error'],
            default => ['message' => $shipment->status->label(), 'alert-type' => 'info'],
        };
    }
}
