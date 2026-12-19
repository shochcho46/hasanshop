@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('user::admin.customers')" :subtitle="__('user::admin.subtitle')" :breadcrumbs="[__('user::admin.customers') => null]" />

<div class="app-content">
    <div class="container-fluid">
        <div class="card" style="border-radius: 14px;">
            <div class="card-header">
                <form method="GET" action="{{ route('admin.customers.index') }}" class="row g-2 align-items-end" role="search">
                    <div class="col-md-5">
                        <label for="q" class="form-label small mb-1">{{ __('user::admin.search') }}</label>
                        <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100"
                               class="form-control form-control-sm" placeholder="{{ __('user::admin.search_placeholder') }}">
                    </div>
                    <div class="col-md-2">
                        <label for="status" class="form-label small mb-1">{{ __('user::admin.status') }}</label>
                        <select id="status" name="status" class="form-select form-select-sm">
                            <option value="">{{ __('user::admin.all') }}</option>
                            <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('user::admin.active') }}</option>
                            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('user::admin.inactive') }}</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label for="verified" class="form-label small mb-1">{{ __('user::admin.mobile_verified') }}</label>
                        <select id="verified" name="verified" class="form-select form-select-sm">
                            <option value="">{{ __('user::admin.all') }}</option>
                            <option value="yes" @selected(($filters['verified'] ?? '') === 'yes')>{{ __('user::admin.yes') }}</option>
                            <option value="no" @selected(($filters['verified'] ?? '') === 'no')>{{ __('user::admin.no') }}</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i> {{ __('user::admin.filter') }}</button>
                        <a href="{{ route('admin.customers.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('user::admin.reset') }}</a>
                    </div>
                </form>
                @error('q') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">#</th>
                                <th scope="col">{{ __('user::admin.name') }}</th>
                                <th scope="col">{{ __('user::admin.mobile') }}</th>
                                <th scope="col">{{ __('user::admin.email') }}</th>
                                <th scope="col" class="text-end">{{ __('user::admin.orders') }}</th>
                                <th scope="col" class="text-end">{{ __('user::admin.total_spent') }}</th>
                                <th scope="col">{{ __('user::admin.status') }}</th>
                                <th scope="col">{{ __('user::admin.joined') }}</th>
                                <th scope="col"><span class="visually-hidden">{{ __('user::admin.actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($customers as $customer)
                                <tr>
                                    <td>{{ $customer->id }}</td>
                                    <td>{{ $customer->name }}</td>
                                    <td>
                                        {{ $customer->phone }}
                                        @if ($customer->phone_verified_at)
                                            <i class="bi bi-patch-check-fill text-success" title="{{ __('user::admin.verified') }}" aria-label="{{ __('user::admin.verified') }}"></i>
                                        @endif
                                    </td>
                                    <td>{{ $customer->email ?? '—' }}</td>
                                    <td class="text-end">{{ $ordersAvailable ? localized_number((int) $customer->orders_count) : '—' }}</td>
                                    <td class="text-end">{{ $ordersAvailable ? money($customer->orders_total ?? '0') : '—' }}</td>
                                    <td>
                                        <span class="badge {{ $customer->isActive() ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $customer->isActive() ? __('user::admin.active') : __('user::admin.inactive') }}
                                        </span>
                                    </td>
                                    <td>{{ localized_date($customer->created_at) }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="btn btn-sm btn-outline-primary">{{ __('user::admin.view') }}</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center text-muted py-4">{{ __('user::admin.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($customers->hasPages())
                <div class="card-footer">{{ $customers->links() }}</div>
            @endif
        </div>
        @unless ($ordersAvailable)
            <p class="small text-muted mt-2">{{ __('user::admin.orders_module_missing') }}</p>
        @endunless
    </div>
</div>
@endsection
