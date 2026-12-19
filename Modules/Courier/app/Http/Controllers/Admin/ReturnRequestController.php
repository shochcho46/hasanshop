<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Courier\Contracts\Capabilities\Returns;
use Modules\Courier\Enums\StatusLogSource;
use Modules\Courier\Http\Controllers\Admin\Concerns\InteractsWithCourierAccount;
use Modules\Courier\Http\Requests\ReturnRequestRequest;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Services\StatusMapper;

/** Return requests: ask for a parcel to be brought back before delivery; list and view them. */
class ReturnRequestController extends Controller
{
    use InteractsWithCourierAccount;

    public function __construct(
        private readonly CourierManager $couriers,
        private readonly StatusMapper $mapper,
    ) {}

    public function index(Request $request): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, Returns::class);
        $page = max(1, $request->integer('page', 1));

        return view('courier::admin.returns.index', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'page' => $page,
            'reply' => $provider->isConfigured() ? $provider->returnRequests($page) : null,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, Returns::class);

        return view('courier::admin.tools.result', [
            'title' => __('courier::accounts.returns.detail_title', ['id' => $id]),
            'reply' => $provider->returnRequest($id),
            'back' => route('admin.courier.returns.index', $this->accountQuery($account)),
            'breadcrumb' => __('courier::accounts.returns.title'),
        ]);
    }

    public function create(Request $request): View
    {
        $account = $this->account($request, $this->couriers);
        $this->capable($this->couriers, $account, Returns::class);

        return view('courier::admin.returns.create', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'prefill' => $request->only(['consignment_id', 'invoice', 'tracking_code']),
        ]);
    }

    public function store(ReturnRequestRequest $request): RedirectResponse
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, Returns::class);
        $data = $request->returnData();
        $reply = $provider->createReturn($data);

        if (! $reply->ok) {
            return back()->withInput()->with(['message' => __('courier::accounts.errors.request_failed', ['error' => $reply->error]), 'alert-type' => 'error']);
        }

        // Keep it on the parcel's history when it is one of ours.
        $shipment = CourierShipment::query()
            ->where(fn ($q) => $q
                ->when($data['consignment_id'] ?? null, fn ($q, $v) => $q->orWhere('consignment_id', $v))
                ->when($data['invoice'] ?? null, fn ($q, $v) => $q->orWhere('invoice', $v))
                ->when($data['tracking_code'] ?? null, fn ($q, $v) => $q->orWhere('tracking_code', $v)))
            ->first();

        if ($shipment !== null) {
            $this->mapper->log($shipment, $shipment->courier_status, StatusLogSource::Manual, 'Return requested: '.($data['reason'] ?? ''), $reply->data);
        }

        return redirect()->route('admin.courier.returns.index', $this->accountQuery($account))
            ->with(['message' => $reply->message() ?? __('courier::accounts.flash.return_sent'), 'alert-type' => 'success']);
    }
}
