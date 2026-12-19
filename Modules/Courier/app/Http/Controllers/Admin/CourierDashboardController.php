<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Modules\Courier\Contracts\Capabilities\AccountReports;
use Modules\Courier\Contracts\Capabilities\HasBalance;
use Modules\Courier\Http\Controllers\Admin\Concerns\InteractsWithCourierAccount;
use Modules\Courier\Http\Requests\CourierDashboardRequest;
use Modules\Courier\Services\CourierManager;

/** Live courier figures for one account: balance, parcels per state, booking stats for a date range. */
class CourierDashboardController extends Controller
{
    use InteractsWithCourierAccount;

    public function __construct(private readonly CourierManager $couriers) {}

    public function index(CourierDashboardRequest $request): View
    {
        $validated = $request->validated();

        $account = $this->account($request, $this->couriers);
        $provider = $this->couriers->forAccount($account);
        $configured = $provider->isConfigured();

        $from = $validated['from'] ?? Carbon::today()->subDays(29)->toDateString();
        $to = $validated['to'] ?? Carbon::today()->toDateString();

        return view('courier::admin.dashboard.index', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'configured' => $configured,
            'balance' => $configured && $provider instanceof HasBalance ? $provider->balanceReply() : null,
            'states' => $configured && $provider instanceof AccountReports ? $provider->parcelStates() : null,
            'stats' => $configured && $provider instanceof AccountReports ? $provider->stats($from, $to) : null,
            'from' => $from,
            'to' => $to,
        ]);
    }

    public function parcels(Request $request, string $state): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, AccountReports::class);
        $page = max(1, $request->integer('page', 1));

        return view('courier::admin.dashboard.parcels', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'state' => $state,
            'page' => $page,
            'reply' => $provider->parcelsInState($state, $page),
        ]);
    }
}
