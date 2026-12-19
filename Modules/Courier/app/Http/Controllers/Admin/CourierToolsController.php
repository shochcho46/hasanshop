<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Courier\Contracts\Capabilities\FraudCheck;
use Modules\Courier\Contracts\Capabilities\Lookups;
use Modules\Courier\Contracts\Capabilities\TrackingHistory;
use Modules\Courier\Contracts\CourierProvider;
use Modules\Courier\Http\Controllers\Admin\Concerns\InteractsWithCourierAccount;
use Modules\Courier\Http\Requests\FraudCheckRequest;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Support\CourierReply;

/** Lookups: fraud check, delivery areas, a shipment's tracking history and return status. */
class CourierToolsController extends Controller
{
    use InteractsWithCourierAccount;

    public function __construct(private readonly CourierManager $couriers) {}

    public function fraud(FraudCheckRequest $request): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, FraudCheck::class);
        $phone = $request->phone();

        return view('courier::admin.tools.fraud', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'phone' => $phone,
            'reply' => $phone !== null ? $provider->fraudCheck($phone) : null,
        ]);
    }

    public function policeStations(Request $request): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, Lookups::class);

        return view('courier::admin.tools.police-stations', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'reply' => $provider->policeStations(),
        ]);
    }

    public function tracking(CourierShipment $shipment): View
    {
        $provider = $this->shipmentProvider($shipment);

        return $this->result($shipment, __('courier::accounts.tracking.title', ['order' => $shipment->invoice]), $provider->trackingHistory($shipment));
    }

    public function returnStatus(CourierShipment $shipment): View
    {
        $provider = $this->shipmentProvider($shipment);

        return $this->result($shipment, __('courier::accounts.tracking.return_title', ['order' => $shipment->invoice]), $provider->returnStatus($shipment));
    }

    /** @return TrackingHistory&CourierProvider */
    private function shipmentProvider(CourierShipment $shipment): TrackingHistory
    {
        $provider = $this->couriers->forShipment($shipment);
        abort_unless($provider instanceof TrackingHistory, 404, __('courier::accounts.errors.unsupported'));

        return $provider;
    }

    private function result(CourierShipment $shipment, string $title, CourierReply $reply): View
    {
        return view('courier::admin.tools.result', [
            'title' => $title,
            'reply' => $reply,
            'back' => route('admin.courier.show', $shipment),
            'breadcrumb' => $shipment->invoice,
        ]);
    }
}
