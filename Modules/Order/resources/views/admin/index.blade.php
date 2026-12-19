@extends('layouts.app')

@use('Modules\Order\Enums\OrderStatus')

@php
    $baseFilters = collect($filters)->except(['status', 'page'])->all();
    $activeStatus = $filters['status'] ?? null;
@endphp

@section('content')
<x-admin.page-header :title="__('order::admin.orders')" :subtitle="__('order::admin.subtitle')" :breadcrumbs="[__('order::admin.orders') => null]">
    <x-slot:actions>
        @can('orders.export')
            <a href="{{ route('admin.orders.export', $filters) }}" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-download"></i> {{ __('order::admin.export_filtered') }}
            </a>
        @endcan
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        <ul class="nav nav-pills flex-nowrap overflow-auto mb-3 gap-1 order-status-tabs" role="tablist" aria-label="{{ __('order::admin.status_tabs') }}">
            <li class="nav-item">
                <a class="nav-link text-nowrap {{ $activeStatus === null ? 'active' : '' }}" href="{{ route('admin.orders.index', $baseFilters) }}" @if ($activeStatus === null) aria-current="page" @endif>
                    {{ __('order::admin.all') }} <span class="badge rounded-pill {{ $activeStatus === null ? 'text-bg-light' : 'text-bg-secondary' }}">{{ localized_number($counts['all']) }}</span>
                </a>
            </li>
            @foreach ($statuses as $status)
                <li class="nav-item">
                    <a class="nav-link text-nowrap {{ $activeStatus === $status->value ? 'active' : '' }}"
                       href="{{ route('admin.orders.index', $baseFilters + ['status' => $status->value]) }}"
                       @if ($activeStatus === $status->value) aria-current="page" @endif
                       data-status-tab="{{ $status->value }}">
                        {{ $status->label() }} <span class="badge rounded-pill {{ $activeStatus === $status->value ? 'text-bg-light' : 'text-bg-'.$status->color() }}">{{ localized_number($counts[$status->value]) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <x-admin.filter-bar :action="route('admin.orders.index')" :reset-url="route('admin.orders.index')">
                    @if ($activeStatus)
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                    @endif
                    <div class="col-md-3">
                        <label class="form-label mb-1" for="q">{{ __('order::admin.search') }}</label>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('order::admin.search_placeholder') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1" for="payment_method">{{ __('order::admin.payment_method') }}</label>
                        <select id="payment_method" name="payment_method" class="form-select">
                            <option value="">{{ __('order::admin.all_methods') }}</option>
                            @foreach ($paymentMethods as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['payment_method'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label mb-1" for="payment_status">{{ __('order::admin.payment_status') }}</label>
                        <select id="payment_status" name="payment_status" class="form-select">
                            <option value="">{{ __('order::admin.any') }}</option>
                            @foreach ($paymentStatuses as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['payment_status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto d-flex gap-2">
                        <x-daterange />
                    </div>
                </x-admin.filter-bar>

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @if ($orders->isEmpty())
                    <x-admin.empty-state :title="__('order::admin.no_orders')" icon="bi bi-bag" />
                @else
                    @can('orders.export')
                        <form id="orders-export-form" method="get" action="{{ route('admin.orders.export') }}" class="d-flex align-items-center gap-2 mb-2">
                            @foreach ($filters as $key => $value)
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endforeach
                            <button type="submit" class="btn btn-sm btn-outline-secondary" id="export-selected" disabled>
                                <i class="bi bi-filetype-csv"></i> {!! __('order::admin.export_selected', ['count' => '<span data-selected-count>'.e(bn_digits(0)).'</span>']) !!}
                            </button>
                            <span class="small text-body-secondary">{{ __('order::admin.export_hint') }}</span>
                        </form>
                    @endcan

                    <div class="table-responsive" style="max-height:70vh">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light" style="position:sticky;top:0;z-index:2">
                                <tr>
                                    @can('orders.export')
                                        <th style="width:2rem"><input type="checkbox" class="form-check-input" id="select-all-orders" aria-label="{{ __('order::admin.select_all') }}"></th>
                                    @endcan
                                    <th>{{ __('order::admin.col_order') }}</th>
                                    <th>{{ __('order::admin.col_customer') }}</th>
                                    <th>{{ __('order::admin.col_mobile') }}</th>
                                    <th class="text-end">{{ __('order::admin.col_amount') }}</th>
                                    <th>{{ __('order::admin.col_payment') }}</th>
                                    <th>{{ __('order::admin.col_payment_status') }}</th>
                                    <th>{{ __('order::admin.col_status') }}</th>
                                    <th>{{ __('order::admin.col_date') }}</th>
                                    <th>{{ __('order::admin.col_courier') }}</th>
                                    <th class="text-end">{{ __('order::admin.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    @php $shipment = $shipments->get($order->id); @endphp
                                    <tr>
                                        @can('orders.export')
                                            <td><input type="checkbox" class="form-check-input order-select" name="ids[]" value="{{ $order->id }}" form="orders-export-form" aria-label="{{ __('order::admin.select_order', ['number' => $order->order_number]) }}"></td>
                                        @endcan
                                        <td>
                                            <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                            <div class="small text-body-secondary">{{ trans_choice('order::admin.items_count', $order->items_count, ['count' => localized_number($order->items_count)]) }}</div>
                                        </td>
                                        <td>{{ $order->customer_name }}</td>
                                        <td class="text-nowrap"><a href="tel:{{ $order->customer_phone }}">{{ $order->customer_phone }}</a></td>
                                        <td class="text-end fw-semibold text-nowrap">{{ money($order->grand_total) }}</td>
                                        <td class="small">{{ $order->paymentMethodLabel() }}</td>
                                        <td><x-admin.status-badge :status="$order->payment_status" /></td>
                                        <td><span class="badge rounded-pill text-bg-{{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                                        <td class="small text-nowrap">{{ localized_date($order->created_at, 'd M Y, h:i A') }}</td>
                                        <td class="small">
                                            @if ($shipment)
                                                {{ $shipment->courier_status ? $shipment->courierStatusLabel() : $shipment->status->label() }}
                                                @if ($shipment->tracking_code)<div class="text-body-secondary font-monospace">{{ $shipment->tracking_code }}</div>@endif
                                            @else
                                                <span class="text-body-secondary">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('order::admin.actions') }}</button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <li><a class="dropdown-item" href="{{ route('admin.orders.show', $order) }}"><i class="bi bi-eye"></i> {{ __('order::admin.view') }}</a></li>
                                                    @can('orders.update')
                                                        @if ($order->status === OrderStatus::Pending)
                                                            <li><a class="dropdown-item" href="{{ route('admin.orders.show', [$order, 'action' => 'confirm']) }}"><i class="bi bi-check2-circle"></i> {{ __('order::admin.confirm') }}</a></li>
                                                        @endif
                                                    @endcan
                                                    <li><a class="dropdown-item" href="{{ route('admin.orders.invoice', $order) }}" target="_blank" rel="noopener"><i class="bi bi-printer"></i> {{ __('order::admin.print_invoice') }}</a></li>
                                                    <li><a class="dropdown-item" href="{{ route('admin.orders.packing-slip', $order) }}" target="_blank" rel="noopener"><i class="bi bi-box"></i> {{ __('order::admin.packing_slip') }}</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('custome-js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var all = document.getElementById('select-all-orders');
    var boxes = Array.prototype.slice.call(document.querySelectorAll('.order-select'));
    var button = document.getElementById('export-selected');
    if (!button) { return; }
    var counter = button.querySelector('[data-selected-count]');

    function refresh() {
        var n = boxes.filter(function (b) { return b.checked; }).length;
        counter.textContent = @json(app()->getLocale()) === 'bn' ? String(n).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : n;
        button.disabled = n === 0;
        if (all) { all.checked = n > 0 && n === boxes.length; all.indeterminate = n > 0 && n < boxes.length; }
    }

    boxes.forEach(function (b) { b.addEventListener('change', refresh); });
    if (all) {
        all.addEventListener('change', function () {
            boxes.forEach(function (b) { b.checked = all.checked; });
            refresh();
        });
    }
    refresh();
});
</script>
@endpush
