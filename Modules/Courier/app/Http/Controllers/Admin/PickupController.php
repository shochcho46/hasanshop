<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Courier\Contracts\Capabilities\Pickups;
use Modules\Courier\Http\Controllers\Admin\Concerns\InteractsWithCourierAccount;
use Modules\Courier\Http\Requests\PickupRequest;
use Modules\Courier\Services\CourierManager;

/** Ask the courier to send a rider to collect booked parcels. */
class PickupController extends Controller
{
    use InteractsWithCourierAccount;

    public function __construct(private readonly CourierManager $couriers) {}

    public function create(Request $request): View
    {
        $account = $this->account($request, $this->couriers);
        $this->capable($this->couriers, $account, Pickups::class);

        return view('courier::admin.pickups.create', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'defaults' => [
                'pickup_name' => $account->setting('pickup_name') ?? setting('courier.pickup_name'),
                'pickup_phone' => $account->setting('pickup_phone') ?? setting('courier.pickup_phone'),
                'pickup_address' => $account->setting('pickup_address') ?? setting('courier.pickup_address'),
            ],
        ]);
    }

    public function store(PickupRequest $request): RedirectResponse
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, Pickups::class);
        $reply = $provider->createPickup($request->pickupData());

        if (! $reply->ok) {
            return back()->withInput()->with(['message' => __('courier::accounts.errors.request_failed', ['error' => $reply->error]), 'alert-type' => 'error']);
        }

        return redirect()->route('admin.courier.pickups.create', $this->accountQuery($account))
            ->with('courier_reply', $reply->data)
            ->with(['message' => $reply->message() ?? __('courier::accounts.flash.pickup_sent'), 'alert-type' => 'success']);
    }
}
