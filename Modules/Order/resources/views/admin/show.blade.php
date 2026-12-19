@extends('layouts.app')

@use('Modules\Order\Enums\OrderStatus')

@php
    $allowed = $order->status->allowedTransitions();
    $can = fn (OrderStatus $s) => in_array($s, $allowed, true);
    $primary = match (true) {
        $can(OrderStatus::Confirmed) => ['modal' => 'confirmOrderModal', 'label' => __('order::admin.confirm_order'), 'icon' => 'bi-check2-circle', 'class' => 'btn-primary'],
        $can(OrderStatus::Shipped) => ['modal' => 'shipOrderModal', 'label' => __('order::admin.mark_shipped'), 'icon' => 'bi-truck', 'class' => 'btn-primary'],
        $can(OrderStatus::Delivered) => ['modal' => 'deliverOrderModal', 'label' => __('order::admin.mark_delivered'), 'icon' => 'bi-box-seam', 'class' => 'btn-success'],
        default => null,
    };
    $feeEditable = in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed], true);
    $actionErrors = $errors->getBag('orderAction');
@endphp

@section('content')
<div class="app-content-header">
    <div class="container-fluid">
        <nav aria-label="{{ __('order::admin.orders') }}" class="small mb-1">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ route('admin.orders.index') }}">{{ __('order::admin.orders') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ $order->order_number }}</li>
            </ol>
        </nav>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h1 class="page-title mb-0">{{ $order->order_number }}</h1>
                <span class="badge rounded-pill fs-6 text-bg-{{ $order->status->color() }}" data-order-status="{{ $order->status->value }}">{{ $order->status->label() }}</span>
                <x-admin.status-badge :status="$order->payment_status" />
                <span class="small text-body-secondary">{{ __('order::admin.placed', ['date' => localized_date($order->created_at, 'd M Y, h:i A')]) }}</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @can('orders.update')
                    @if ($primary)
                        <button type="button" class="btn {{ $primary['class'] }}" data-bs-toggle="modal" data-bs-target="#{{ $primary['modal'] }}">
                            <i class="bi {{ $primary['icon'] }}"></i> {{ $primary['label'] }}
                        </button>
                    @endif
                    @if ($feeEditable)
                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#deliveryFeeModal">
                            <i class="bi bi-pencil"></i> {{ __('order::admin.edit_delivery_fee') }}
                        </button>
                    @endif
                @endcan
                @can('orders.cancel')
                    @if ($can(OrderStatus::Cancelled))
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelOrderModal"><i class="bi bi-x-circle"></i> {{ __('order::admin.cancel') }}</button>
                    @endif
                    @if ($can(OrderStatus::Returned))
                        <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#returnOrderModal"><i class="bi bi-arrow-return-left"></i> {{ __('order::admin.return') }}</button>
                    @endif
                @endcan
                <div class="btn-group">
                    <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="bi bi-printer"></i> {{ __('order::admin.invoice') }}</a>
                    <a href="{{ route('admin.orders.packing-slip', $order) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="bi bi-box"></i> {{ __('order::admin.packing_slip') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="app-content">
    <div class="container-fluid">
        @if ($actionErrors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($actionErrors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="row g-3">
            {{-- Left: items, totals, timeline --}}
            <div class="col-lg-8">
                <div class="card shadow-sm mb-3" style="border-radius:14px">
                    <div class="card-header"><div class="card-title mb-0"><i class="bi bi-bag"></i> {{ __('order::admin.items') }}</div></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:56px"></th>
                                        <th>{{ __('order::admin.product') }}</th>
                                        <th class="text-end">{{ __('order::admin.unit_price') }}</th>
                                        <th class="text-center">{{ __('order::admin.qty') }}</th>
                                        <th class="text-end">{{ __('order::admin.discount') }}</th>
                                        <th class="text-end">{{ __('order::admin.line_total') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->items as $item)
                                        <tr>
                                            <td>
                                                @if ($item->product)
                                                    <img src="{{ $item->product->imageUrl('thumb') }}" alt="" width="44" height="44" loading="lazy" class="rounded object-fit-cover border">
                                                @else
                                                    <span class="d-inline-flex align-items-center justify-content-center rounded border bg-body-tertiary" style="width:44px;height:44px"><i class="bi bi-image text-body-secondary"></i></span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-medium">
                                                    @if ($item->product && Route::has('admin.products.edit') && ! $item->product->trashed())
                                                        <a href="{{ route('admin.products.edit', $item->product) }}">{{ $item->product_name }}</a>
                                                    @else
                                                        {{ $item->product_name }}
                                                    @endif
                                                </div>
                                                @if ($item->sku)<div class="small text-body-secondary">{{ __('order::admin.sku', ['sku' => $item->sku]) }}</div>@endif
                                            </td>
                                            <td class="text-end text-nowrap">
                                                {{ money($item->unit_price) }}
                                                @if ((string) $item->unit_regular_price !== (string) $item->unit_price)
                                                    <div class="small text-body-secondary text-decoration-line-through">{{ money($item->unit_regular_price) }}</div>
                                                @endif
                                            </td>
                                            <td class="text-center">{{ localized_number($item->quantity) }}</td>
                                            <td class="text-end text-nowrap">{{ \App\Support\Money::of((string) $item->line_discount)->isZero() ? '—' : '−'.money($item->line_discount) }}</td>
                                            <td class="text-end fw-semibold text-nowrap">{{ money($item->line_total) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-transparent">
                        <dl class="row mb-0 ms-auto" style="max-width:360px">
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('order::admin.subtotal') }}</dt><dd class="col-5 text-end mb-1">{{ money($order->subtotal) }}</dd>
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('order::admin.discount') }}</dt><dd class="col-5 text-end mb-1">{{ \App\Support\Money::of((string) $order->discount_total)->isZero() ? money(0) : '−'.money($order->discount_total) }}</dd>
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('order::admin.delivery_fee') }} @if ($order->zoneLabel())<span class="small">({{ $order->zoneLabel() }})</span>@endif</dt><dd class="col-5 text-end mb-1" data-delivery-fee>{{ money($order->delivery_fee) }}</dd>
                            <dt class="col-7 border-top pt-1">{{ __('order::admin.grand_total') }}</dt><dd class="col-5 text-end border-top pt-1 fw-bold mb-1" data-grand-total>{{ money($order->grand_total) }}</dd>
                            <dt class="col-7 fw-normal text-body-secondary">{{ __('order::admin.paid') }}</dt><dd class="col-5 text-end mb-1">{{ money($order->paid_amount) }}</dd>
                            <dt class="col-7">{{ __('order::admin.outstanding') }}</dt><dd class="col-5 text-end fw-semibold mb-0 {{ $outstanding->isZero() ? 'text-success' : 'text-danger' }}">{{ money($outstanding->toDecimal()) }}</dd>
                        </dl>
                    </div>
                </div>

                @include('order::admin.partials.timeline')
            </div>

            {{-- Right: customer, payment, courier, notes --}}
            <div class="col-lg-4">
                <div class="card shadow-sm mb-3" style="border-radius:14px">
                    <div class="card-header"><div class="card-title mb-0"><i class="bi bi-person"></i> {{ __('order::admin.customer') }}</div></div>
                    <div class="card-body">
                        <div class="fw-semibold">{{ $order->customer_name }}</div>
                        <div><a href="tel:{{ $order->customer_phone }}"><i class="bi bi-telephone"></i> {{ $order->customer_phone }}</a></div>
                        <div class="mt-2 small" style="white-space:pre-line">{{ $order->customer_address }}</div>
                        @if ($order->zoneLabel())<div class="small text-body-secondary">{{ $order->zoneLabel() }}</div>@endif
                        <div class="mt-2 small">
                            @if ($order->customer)
                                <i class="bi bi-person-check text-success"></i> {{ __('order::admin.registered_customer') }}
                                @can('customers.view')
                                    · <a href="{{ route('admin.customers.show', $order->customer) }}">{{ __('order::admin.view_profile') }}</a>
                                @endcan
                            @else
                                <span class="text-body-secondary"><i class="bi bi-person"></i> {{ __('order::admin.guest_checkout') }}</span>
                            @endif
                        </div>
                        @if ($order->customer_note)
                            <div class="alert alert-info small mt-3 mb-0"><strong>{{ __('order::admin.customer_note') }}</strong> {{ $order->customer_note }}</div>
                        @endif
                    </div>
                </div>

                <div class="card shadow-sm mb-3" style="border-radius:14px">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <div class="card-title mb-0"><i class="bi bi-credit-card"></i> {{ __('order::admin.payment') }}</div>
                        <x-admin.status-badge :status="$order->payment_status" />
                    </div>
                    <div class="card-body">
                        <dl class="row small mb-2">
                            <dt class="col-5 fw-normal text-body-secondary">{{ __('order::admin.method') }}</dt><dd class="col-7 mb-1">{{ $order->paymentMethodLabel() }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary">{{ __('order::admin.paid') }}</dt><dd class="col-7 mb-1">{{ __('order::admin.paid_of', ['paid' => money($order->paid_amount), 'total' => money($order->grand_total)]) }}</dd>
                            <dt class="col-5 fw-normal text-body-secondary">{{ __('order::admin.outstanding') }}</dt><dd class="col-7 mb-0 fw-semibold">{{ money($outstanding->toDecimal()) }}</dd>
                        </dl>
                        @if ($order->status === OrderStatus::Delivered && ! $outstanding->isZero())
                            <div class="alert alert-warning small py-2">{{ __('order::admin.delivered_unpaid') }}</div>
                        @endif
                        @if ($payments->isNotEmpty())
                            <ul class="list-group list-group-flush small mb-2">
                                @foreach ($payments as $payment)
                                    <li class="list-group-item px-0 d-flex justify-content-between">
                                        <span>
                                            {{ $payment->methodLabel() }} · {{ localized_date($payment->paid_at ?? $payment->created_at) }}
                                            @if ($payment->collectedBy)<span class="text-body-secondary">{{ __('order::admin.by', ['name' => $payment->collectedBy->name]) }}</span>@endif
                                        </span>
                                        <span class="text-nowrap">{{ money($payment->amount) }} <x-admin.status-badge :status="$payment->status" /></span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($collectModal)
                            @can('payments.collect')
                                @if ($order->status !== OrderStatus::Cancelled && ! $outstanding->isZero())
                                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#collectPaymentModal"><i class="bi bi-cash-coin"></i> {{ __('order::admin.record_payment') }}</button>
                                @endif
                            @endcan
                        @endif
                    </div>
                </div>

                @if ($courierPanel)
                    <div class="mb-3">
                        @include('courier::admin.partials.order-panel', ['order' => $order])
                    </div>
                @endif

                <div class="card shadow-sm mb-3" style="border-radius:14px" id="order-notes">
                    <div class="card-header"><div class="card-title mb-0"><i class="bi bi-journal-text"></i> {{ __('order::admin.internal_notes') }}</div></div>
                    <div class="card-body">
                        @can('orders.update')
                            <form method="post" action="{{ route('admin.orders.notes.store', $order) }}" class="mb-3" data-once>
                                @csrf
                                <label for="note_body" class="visually-hidden">{{ __('order::admin.new_note') }}</label>
                                <textarea id="note_body" name="body" rows="2" maxlength="2000" class="form-control @error('body') is-invalid @enderror" placeholder="{{ __('order::admin.note_placeholder') }}" required>{{ old('body') }}</textarea>
                                @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <button type="submit" class="btn btn-sm btn-primary mt-2"><i class="bi bi-plus-lg"></i> {{ __('order::admin.add_note') }}</button>
                            </form>
                        @endcan
                        @forelse ($order->notes as $note)
                            <div class="border-start border-3 ps-2 mb-2">
                                <div class="small" style="white-space:pre-line">{{ $note->body }}</div>
                                <div class="small text-body-secondary">{{ $note->admin?->name ?? __('order::admin.admin') }} · {{ localized_date($note->created_at, 'd M Y, h:i A') }}</div>
                            </div>
                        @empty
                            <div class="small text-body-secondary">{{ __('order::admin.no_notes') }}</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@include('order::admin.partials.action-modals')

@if ($collectModal)
    @can('payments.collect')
        @include('payment::admin.partials.collect-modal', ['order' => $order])
    @endcan
@endif
@endsection
