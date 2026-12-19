@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.dashboard.title')" :subtitle="__('courier::accounts.dashboard.subtitle', ['name' => $account->name])"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.dashboard.title') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.dashboard'])

        @unless ($configured)
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-triangle"></i> {{ __('courier::courier.errors.not_configured_api') }}
                @can('settings.edit')
                    <a href="{{ route('admin.courier.accounts.index') }}" class="alert-link">{{ __('courier::accounts.nav.accounts') }}</a>
                @endcan
            </div>
        @else
            <div class="row g-3 mb-4">
                <div class="col-sm-6 col-xl-3">
                    @php
                        $current = $balance?->ok ? $balance->get('current_balance') : null;
                    @endphp
                    <x-admin.stat-card :title="__('courier::accounts.dashboard.balance')"
                        :value="is_numeric($current) ? money((string) $current) : __('courier::accounts.dashboard.unavailable')"
                        icon="bi bi-wallet2" variant="success" :hint="$balance && ! $balance->ok ? $balance->error : null" />
                </div>
                @can('payments.view')
                    <div class="col-sm-6 col-xl-3">
                        <x-admin.stat-card :title="__('courier::accounts.nav.payouts')" :value="'→'" icon="bi bi-cash-stack" variant="primary"
                            :href="route('admin.courier.payouts.index', $query)" />
                    </div>
                @endcan
                <div class="col-sm-6 col-xl-3">
                    <x-admin.stat-card :title="__('courier::accounts.nav.returns')" :value="'→'" icon="bi bi-arrow-return-left" variant="warning"
                        :href="route('admin.courier.returns.index', $query)" />
                </div>
                <div class="col-sm-6 col-xl-3">
                    <x-admin.stat-card :title="__('courier::accounts.nav.fraud')" :value="'→'" icon="bi bi-shield-check" variant="info"
                        :href="route('admin.courier.fraud', $query)" />
                </div>
            </div>

            <div class="card shadow-sm mb-4" style="border-radius:14px">
                <div class="card-header"><div class="card-title"><i class="bi bi-boxes"></i> {{ __('courier::accounts.dashboard.parcel_states') }}</div></div>
                <div class="card-body">
                    @if ($states && $states->ok && ! array_is_list($states->payload()) && $states->payload() !== [])
                        <div class="row g-3">
                            @foreach ($states->payload() as $state => $figures)
                                <div class="col-sm-6 col-xl-3">
                                    <div class="border rounded-3 p-3 h-100">
                                        <div class="fw-semibold mb-2">{{ \Illuminate\Support\Str::headline((string) $state) }}</div>
                                        @include('courier::admin.partials.data', ['value' => $figures, 'depth' => 1])
                                        @if (is_string($state) && preg_match('/^[A-Za-z0-9_\-]+$/', $state))
                                            <a href="{{ route('admin.courier.parcels', ['state' => $state] + $query) }}" class="small d-inline-block mt-2">{{ __('courier::accounts.dashboard.view_parcels') }} &rarr;</a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        @include('courier::admin.partials.reply', ['reply' => $states])
                    @endif
                </div>
            </div>

            <div class="card shadow-sm" style="border-radius:14px">
                <div class="card-header"><div class="card-title"><i class="bi bi-bar-chart"></i> {{ __('courier::accounts.dashboard.stats') }}</div></div>
                <div class="card-body">
                    <form method="get" action="{{ route('admin.courier.dashboard') }}" class="row g-2 align-items-end mb-3">
                        @unless ($account->isLegacy())
                            <input type="hidden" name="account" value="{{ $account->id }}">
                        @endunless
                        <div class="col-6 col-md-3">
                            <label class="form-label small" for="from">{{ __('courier::accounts.dashboard.from') }}</label>
                            <input type="date" id="from" name="from" value="{{ $from }}" class="form-control form-control-sm @error('from') is-invalid @enderror">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small" for="to">{{ __('courier::accounts.dashboard.to') }}</label>
                            <input type="date" id="to" name="to" value="{{ $to }}" class="form-control form-control-sm @error('to') is-invalid @enderror">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('courier::accounts.dashboard.show') }}</button>
                        </div>
                    </form>
                    @include('courier::admin.partials.reply', ['reply' => $stats])
                </div>
            </div>
        @endunless
    </div>
</div>
@endsection
