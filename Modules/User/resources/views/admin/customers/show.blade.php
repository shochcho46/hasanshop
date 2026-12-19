@extends('layouts.app')

@section('content')
<x-admin.page-header :title="$customer->name" :breadcrumbs="[__('user::admin.customers') => route('admin.customers.index'), '#'.$customer->id => null]" />

<div class="app-content">
    <div class="container-fluid">
        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card h-100" style="border-radius: 14px;">
                    <div class="card-header"><h2 class="card-title h6 mb-0">{{ __('user::admin.profile') }}</h2></div>
                    <div class="card-body">
                        <dl class="row mb-0 small">
                            <dt class="col-5">{{ __('user::admin.mobile') }}</dt>
                            <dd class="col-7">{{ $customer->phone }}
                                <span class="badge {{ $customer->phone_verified_at ? 'text-bg-success' : 'text-bg-warning' }}">{{ $customer->phone_verified_at ? __('user::admin.verified') : __('user::admin.unverified') }}</span>
                            </dd>
                            <dt class="col-5">{{ __('user::admin.email') }}</dt>
                            <dd class="col-7">{{ $customer->email ?? '—' }}</dd>
                            <dt class="col-5">{{ __('user::admin.status') }}</dt>
                            <dd class="col-7">{{ $customer->isActive() ? __('user::admin.active') : __('user::admin.inactive') }}</dd>
                            <dt class="col-5">{{ __('user::admin.joined') }}</dt>
                            <dd class="col-7">{{ localized_date($customer->created_at) }}</dd>
                            @if ($ordersAvailable)
                                <dt class="col-5">{{ __('user::admin.orders') }}</dt>
                                <dd class="col-7">{{ localized_number((int) $customer->orders_count) }}</dd>
                                <dt class="col-5">{{ __('user::admin.total_spent') }}</dt>
                                <dd class="col-7">{{ money($customer->orders_total ?? '0') }}</dd>
                            @endif
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card mb-3" style="border-radius: 14px;">
                    <div class="card-header"><h2 class="card-title h6 mb-0">{{ __('user::admin.saved_addresses', ['count' => localized_number($addresses->count())]) }}</h2></div>
                    <div class="card-body">
                        @forelse ($addresses as $address)
                            <address class="small mb-2 pb-2 border-bottom">
                                <strong>{{ $address->labelText() }}</strong>
                                @if ($address->is_default) <span class="badge text-bg-primary">{{ __('user::admin.default') }}</span> @endif
                                <br>{{ $address->recipient_name }} · {{ $address->phone }}
                                <br>{{ $address->fullAddress() }}
                                @if ($address->zoneLabel()) <span class="text-muted">({{ $address->zoneLabel() }})</span> @endif
                            </address>
                        @empty
                            <p class="text-muted small mb-0">{{ __('user::admin.no_addresses') }}</p>
                        @endforelse
                    </div>
                </div>

                <div class="card" style="border-radius: 14px;">
                    <div class="card-header"><h2 class="card-title h6 mb-0">{{ __('user::admin.recent_orders') }}</h2></div>
                    <div class="card-body p-0">
                        @if (! $ordersAvailable)
                            <p class="text-muted small p-3 mb-0">{{ __('user::admin.orders_appear') }}</p>
                        @elseif ($recentOrders->isEmpty())
                            <p class="text-muted small p-3 mb-0">{{ __('user::admin.no_orders') }}</p>
                        @else
                            <table class="table table-sm mb-0">
                                <thead class="table-light">
                                    <tr><th scope="col">{{ __('user::admin.order') }}</th><th scope="col">{{ __('user::admin.placed') }}</th><th scope="col">{{ __('user::admin.status') }}</th><th scope="col" class="text-end">{{ __('user::admin.total') }}</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentOrders as $order)
                                        <tr>
                                            <td>{{ $order->order_number }}</td>
                                            <td>{{ localized_date($order->created_at) }}</td>
                                            <td>{{ $order->status instanceof \UnitEnum && method_exists($order->status, 'label') ? $order->status->label() : ucfirst((string) $order->status) }}</td>
                                            <td class="text-end">{{ money($order->grand_total) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
