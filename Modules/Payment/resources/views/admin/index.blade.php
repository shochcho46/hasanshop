@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('payment::payment.admin.title')" :subtitle="__('payment::payment.admin.subtitle')" :breadcrumbs="[__('payment::payment.admin.title') => null]" />

<div class="app-content">
    <div class="container-fluid">
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-xl-3">
                <x-admin.stat-card :title="__('payment::payment.admin.collected')" :value="money($totals['completed']->toDecimal())" icon="bi bi-cash-coin" variant="success" :hint="__('payment::payment.admin.collected_hint')" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-admin.stat-card :title="__('payment::payment.admin.refunded')" :value="money($totals['refunded']->toDecimal())" icon="bi bi-arrow-counterclockwise" variant="danger" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-admin.stat-card :title="__('payment::payment.admin.pending_online')" :value="money($totals['pending']->toDecimal())" icon="bi bi-hourglass-split" variant="warning" :hint="__('payment::payment.admin.pending_hint')" />
            </div>
            <div class="col-sm-6 col-xl-3">
                <x-admin.stat-card :title="__('payment::payment.admin.payments')" :value="localized_number($totals['count'])" icon="bi bi-receipt" variant="primary" />
            </div>
        </div>

        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <x-admin.filter-bar :action="route('admin.payments.index')" :reset-url="route('admin.payments.index')">
                    <div class="col-md-3">
                        <label class="form-label small" for="q">{{ __('payment::payment.admin.order_number') }}</label>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('payment::payment.admin.order_number_placeholder') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="method">{{ __('payment::payment.admin.method') }}</label>
                        <select id="method" name="method" class="form-select">
                            <option value="">{{ __('payment::payment.admin.all_methods') }}</option>
                            @foreach ($methods as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['method'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="status">{{ __('payment::payment.admin.status') }}</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">{{ __('payment::payment.admin.any_status') }}</option>
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="from">{{ __('payment::payment.admin.from') }}</label>
                        <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="to">{{ __('payment::payment.admin.to') }}</label>
                        <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
                    </div>
                </x-admin.filter-bar>

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @if ($payments->isEmpty())
                    <x-admin.empty-state :title="__('payment::payment.admin.empty')" icon="bi bi-receipt" />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>{{ __('payment::payment.admin.col_order') }}</th>
                                    <th>{{ __('payment::payment.admin.col_method') }}</th>
                                    <th class="text-end">{{ __('payment::payment.admin.col_amount') }}</th>
                                    <th>{{ __('payment::payment.admin.col_status') }}</th>
                                    <th>{{ __('payment::payment.admin.col_date') }}</th>
                                    <th>{{ __('payment::payment.admin.col_recorded_by') }}</th>
                                    <th class="text-end">{{ __('payment::payment.admin.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payments as $payment)
                                    <tr>
                                        <td class="text-body-secondary small">{{ $payment->id }}</td>
                                        <td>
                                            @if ($payment->order)
                                                @if (Route::has('admin.orders.show'))
                                                    <a href="{{ route('admin.orders.show', $payment->order) }}" class="fw-medium">{{ $payment->order->order_number }}</a>
                                                @else
                                                    <span class="fw-medium">{{ $payment->order->order_number }}</span>
                                                @endif
                                                <div class="small text-body-secondary">{{ $payment->order->customer_name }} · <x-admin.status-badge :status="$payment->order->payment_status" /></div>
                                            @else
                                                <span class="text-body-secondary">—</span>
                                            @endif
                                        </td>
                                        <td class="small">{{ $payment->methodLabel() }}</td>
                                        <td class="text-end fw-semibold">{{ money($payment->amount) }}</td>
                                        <td><x-admin.status-badge :status="$payment->status" /></td>
                                        <td class="small text-nowrap">{{ localized_date($payment->paid_at ?? $payment->created_at) }}</td>
                                        <td class="small">
                                            {{ $payment->collectedBy?->name ?? ($payment->method === 'cod' || $payment->method === 'manual' ? '—' : __('payment::payment.admin.gateway')) }}
                                            @if ($payment->reference)<div class="text-body-secondary">{{ __('payment::payment.admin.ref', ['reference' => $payment->reference]) }}</div>@endif
                                            @if ($payment->note)<div class="text-body-secondary">{{ \Illuminate\Support\Str::limit($payment->note, 80) }}</div>@endif
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @can('payments.collect')
                                                @if ($payment->status === \Modules\Payment\Enums\PaymentRecordStatus::Completed)
                                                    <form method="post" action="{{ route('admin.payments.refund', $payment) }}" class="d-inline"
                                                          onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('payment::payment.admin.refund_confirm')) }});">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-arrow-counterclockwise"></i> {{ __('payment::payment.admin.mark_refunded') }}</button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $payments->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
