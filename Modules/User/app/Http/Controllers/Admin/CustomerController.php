<?php

namespace Modules\User\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Modules\User\Http\Requests\CustomerSearchRequest;
use Modules\User\Support\PhoneNormalizer;

/** Admin customers list (permission customers.view). Read-only. */
class CustomerController extends Controller
{
    public function index(CustomerSearchRequest $request): View
    {
        $filters = $request->validated();
        $ordersAvailable = User::hasOrdersModule();

        $customers = User::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $term = trim($term);
                $phone = PhoneNormalizer::normalize($term);
                $like = '%'.addcslashes($term, '%_\\').'%';

                $query->where(function (Builder $q) use ($like, $phone) {
                    $q->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like);

                    if ($phone) {
                        $q->orWhere('phone', $phone);
                    }
                });
            })
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $q) => $q->where('status', 1))
            ->when(($filters['status'] ?? null) === 'inactive', fn (Builder $q) => $q->where('status', '!=', 1))
            ->when(($filters['verified'] ?? null) === 'yes', fn (Builder $q) => $q->whereNotNull('phone_verified_at'))
            ->when(($filters['verified'] ?? null) === 'no', fn (Builder $q) => $q->whereNull('phone_verified_at'))
            ->when($ordersAvailable, fn (Builder $q) => $this->withOrderStats($q))
            ->withCount('addresses')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('user::admin.customers.index', [
            'customers' => $customers,
            'filters' => $filters,
            'ordersAvailable' => $ordersAvailable,
        ]);
    }

    public function show(User $customer): View
    {
        $ordersAvailable = User::hasOrdersModule();

        if ($ordersAvailable) {
            $customer = User::query()->whereKey($customer->getKey())->tap(fn (Builder $q) => $this->withOrderStats($q))->firstOrFail();
        }

        return view('user::admin.customers.show', [
            'customer' => $customer,
            'addresses' => $customer->addresses()->get(),
            'ordersAvailable' => $ordersAvailable,
            'recentOrders' => $ordersAvailable ? $customer->orders()->latest('id')->limit(10)->get() : collect(),
        ]);
    }

    /** orders_count (all orders) and orders_total (grand_total of orders that were not cancelled or returned). */
    private function withOrderStats(Builder $query): Builder
    {
        return $query
            ->withCount('orders')
            ->withSum(['orders as orders_total' => fn (Builder $q) => $q->whereNotIn('status', ['cancelled', 'returned'])], 'grand_total');
    }
}
