@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.bulk.title')" :subtitle="__('courier::accounts.bulk.subtitle', ['limit' => localized_number($limit)])"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.bulk.title') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.bulk.index'])

        @if ($result = session('courier_bulk_result'))
            <div class="row g-3 mb-4">
                <div class="col-lg-4">
                    <div class="card border-success h-100" style="border-radius:14px">
                        <div class="card-header text-success fw-semibold">{{ __('courier::accounts.bulk.booked_title') }} ({{ localized_number(count($result['booked'])) }})</div>
                        <ul class="list-group list-group-flush small">
                            @forelse ($result['booked'] as $row)
                                <li class="list-group-item">{{ $row['invoice'] }} · <span class="font-monospace">{{ $row['consignment'] }}</span> @if ($row['tracking']) · {{ $row['tracking'] }} @endif</li>
                            @empty
                                <li class="list-group-item text-body-secondary">—</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card border-danger h-100" style="border-radius:14px">
                        <div class="card-header text-danger fw-semibold">{{ __('courier::accounts.bulk.failed_title') }} ({{ localized_number(count($result['failed'])) }})</div>
                        <ul class="list-group list-group-flush small">
                            @forelse ($result['failed'] as $invoice => $error)
                                <li class="list-group-item"><strong>{{ $invoice }}</strong>: {{ $error }}</li>
                            @empty
                                <li class="list-group-item text-body-secondary">—</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card border-warning h-100" style="border-radius:14px">
                        <div class="card-header text-warning-emphasis fw-semibold">{{ __('courier::accounts.bulk.skipped_title') }} ({{ localized_number(count($result['skipped'])) }})</div>
                        <ul class="list-group list-group-flush small">
                            @forelse ($result['skipped'] as $number => $reason)
                                <li class="list-group-item"><strong>{{ $number }}</strong>: {{ $reason }}</li>
                            @empty
                                <li class="list-group-item text-body-secondary">—</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        @unless ($ready)
            <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> {{ __('courier::courier.errors.not_configured', ['provider' => $account->name]) }}</div>
        @endunless

        <form action="{{ route('admin.courier.bulk.store') }}" method="post" class="card shadow-sm" style="border-radius:14px" data-bulk-form>
            @csrf
            @unless ($account->isLegacy())
                <input type="hidden" name="account" value="{{ $account->id }}">
            @endunless
            <div class="card-body p-0">
                @error('orders')
                    <div class="alert alert-danger m-3">{{ $message }}</div>
                @enderror
                @if ($orders->isEmpty())
                    <x-admin.empty-state :title="__('courier::accounts.bulk.empty')" icon="bi bi-check2-circle" />
                @else
                    <div class="table-responsive" style="max-height:60vh">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width:2rem"><input type="checkbox" class="form-check-input" data-bulk-all aria-label="{{ __('courier::accounts.bulk.select_all') }}"></th>
                                    <th>{{ __('courier::accounts.bulk.order') }}</th>
                                    <th>{{ __('courier::accounts.bulk.customer') }}</th>
                                    <th>{{ __('courier::accounts.bulk.phone') }}</th>
                                    <th>{{ __('courier::accounts.bulk.address') }}</th>
                                    <th class="text-end">{{ __('courier::accounts.bulk.cod') }}</th>
                                    <th>{{ __('courier::accounts.bulk.placed') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($orders as $order)
                                    <tr>
                                        <td><input type="checkbox" class="form-check-input" name="orders[]" value="{{ $order->id }}" id="bulk-{{ $order->id }}" data-bulk-item @checked(in_array((string) $order->id, (array) old('orders', []), true))></td>
                                        <td><label for="bulk-{{ $order->id }}" class="mb-0">
                                            @if (Route::has('admin.orders.show'))
                                                <a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                                            @else
                                                {{ $order->order_number }}
                                            @endif
                                        </label></td>
                                        <td>{{ $order->customer_name }}</td>
                                        <td class="text-nowrap">{{ $order->customer_phone }}</td>
                                        <td class="small">{{ \Illuminate\Support\Str::limit($order->customer_address, 60) }}</td>
                                        <td class="text-end"><x-admin.money :amount="$outstanding[$order->id]" /></td>
                                        <td class="small text-nowrap">{{ localized_date($order->created_at, 'd M, H:i') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
            @if ($orders->isNotEmpty())
                <div class="card-footer d-flex flex-wrap align-items-center gap-3">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="mark_shipped" value="1" id="bulk-ship" @checked(old('mark_shipped', true))>
                        <label class="form-check-label" for="bulk-ship">{{ __('courier::accounts.bulk.mark_shipped') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary ms-auto" @disabled(! $ready) onclick="this.disabled = true; this.form.submit();">
                        <i class="bi bi-send"></i> {{ __('courier::accounts.bulk.submit') }} (<span data-bulk-count>0</span>)
                    </button>
                </div>
            @endif
        </form>
    </div>
</div>
@push('custome-js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.querySelector('[data-bulk-form]');
            if (!form) { return; }
            var all = form.querySelector('[data-bulk-all]');
            var items = form.querySelectorAll('[data-bulk-item]');
            var count = form.querySelector('[data-bulk-count]');
            var limit = {{ (int) $limit }};
            function update() {
                var n = form.querySelectorAll('[data-bulk-item]:checked').length;
                if (count) { count.textContent = n; }
            }
            if (all) {
                all.addEventListener('change', function () {
                    var picked = 0;
                    items.forEach(function (box) { box.checked = all.checked && picked++ < limit; });
                    update();
                });
            }
            items.forEach(function (box) { box.addEventListener('change', update); });
            update();
        });
    </script>
@endpush
@endsection
