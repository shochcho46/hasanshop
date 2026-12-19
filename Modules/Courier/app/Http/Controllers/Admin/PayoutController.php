<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Courier\Contracts\Capabilities\Payments;
use Modules\Courier\Http\Controllers\Admin\Concerns\InteractsWithCourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\CourierManager;

/** Payouts the courier has made: list, and one payout with the store orders it settled. */
class PayoutController extends Controller
{
    use InteractsWithCourierAccount;

    public function __construct(private readonly CourierManager $couriers) {}

    public function index(Request $request): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, Payments::class);
        $page = max(1, $request->integer('page', 1));

        return view('courier::admin.payouts.index', [
            'account' => $account,
            'accounts' => $this->switcherAccounts($this->couriers),
            'query' => $this->accountQuery($account),
            'page' => $page,
            'reply' => $provider->isConfigured() ? $provider->payments($page) : null,
        ]);
    }

    public function show(Request $request, string $id): View
    {
        $account = $this->account($request, $this->couriers);
        $provider = $this->capable($this->couriers, $account, Payments::class);
        $reply = $provider->payment($id);

        $consignments = [];
        $data = $reply->data ?? [];
        array_walk_recursive($data, function ($value, $key) use (&$consignments) {
            if ($key === 'consignment_id' && is_scalar($value) && (string) $value !== '') {
                $consignments[] = (string) $value;
            }
        });

        $matched = $consignments === [] ? collect() : CourierShipment::query()
            ->whereIn('consignment_id', array_unique($consignments))
            ->with('order:id,order_number,customer_name,grand_total,payment_status')
            ->get();

        return view('courier::admin.payouts.show', [
            'account' => $account,
            'query' => $this->accountQuery($account),
            'id' => $id,
            'reply' => $reply,
            'matched' => $matched,
        ]);
    }
}
