<?php

namespace Modules\User\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\User\Services\AddressService;
use Modules\User\Services\GuestOrderClaimService;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AddressService $addresses, GuestOrderClaimService $claims): View
    {
        /** @var User $user */
        $user = $request->user();

        $ordersAvailable = User::hasOrdersModule();
        $recentOrders = $ordersAvailable ? $user->orders()->latest('id')->limit(5)->get() : collect();
        $orderCount = $ordersAvailable ? $user->orders()->count() : 0;

        // Overview counters (parallax upgrade): one grouped count plus the delivered totals, summed with Money.
        $stats = ['inProgress' => 0, 'delivered' => 0, 'spent' => '0.00'];
        if ($ordersAvailable && $orderCount > 0) {
            $byStatus = $user->orders()->toBase()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
            $stats['inProgress'] = (int) ($byStatus['pending'] ?? 0) + (int) ($byStatus['confirmed'] ?? 0) + (int) ($byStatus['shipped'] ?? 0);
            $stats['delivered'] = (int) ($byStatus['delivered'] ?? 0);
            $stats['spent'] = $user->orders()->where('status', 'delivered')->pluck('grand_total')
                ->reduce(fn (Money $carry, $total) => $carry->add(Money::from((string) $total)), Money::zero())
                ->toDecimal();
        }

        return view('user::account.dashboard', [
            'user' => $user,
            'ordersAvailable' => $ordersAvailable,
            'orderCount' => $orderCount,
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'defaultAddress' => $addresses->defaultFor($user),
            'addressCount' => $user->addresses()->count(),
            'claimableCount' => $claims->claimableCount($user),
        ]);
    }
}
