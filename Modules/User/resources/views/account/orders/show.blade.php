@extends('user::layouts.account')

@section('title', __('user::account.orders.order_title', ['number' => $order->order_number]))
@section('acc_lead')
    <span>{{ __('user::account.orders.placed', ['date' => localized_date($order->created_at, 'd M Y, h:i A')]) }}</span>
@endsection

@php
    $courier = $courier ?? null;
    $discount = \App\Support\Money::of($order->discount_total);
    $paid = \App\Support\Money::of($order->paid_amount ?? '0');
    $due = \App\Support\Money::of($order->grand_total)->subtract($paid);
    $history = $order->histories->filter->isStatusChange();
@endphp

@section('account')
    <p class="acc-back"><a href="{{ route('account.orders.index') }}" class="acc-link"><x-storefront::icon name="arrow-left" :size="16" /> {{ __('user::account.orders.back') }}</a></p>

    <section class="acc-card ostatus" aria-label="{{ __('user::account.orders.status') }}" data-enter>
        <header class="ostatus__head">
            <div class="ostatus__pills">
                @include('user::account.partials.status-pill', ['status' => $order->status, 'label' => null])
                @include('user::account.partials.status-pill', ['status' => $order->payment_status, 'label' => null])
            </div>
            <div class="ostatus__total">
                <span class="muted">{{ __('user::account.orders.total') }}</span>
                <strong data-count="{{ \App\Support\Money::of($order->grand_total)->toDecimal() }}">{{ money($order->grand_total) }}</strong>
            </div>
        </header>
        @include('user::account.partials.status-timeline', ['order' => $order])
    </section>

    <div class="acc-grid acc-grid--detail">
        <section class="acc-card" aria-labelledby="items-title" data-enter>
            <h2 class="acc-h" id="items-title">{{ __('user::account.orders.items') }}</h2>
            <ul class="oitems" data-enter="children">
                @foreach ($order->items as $item)
                    <li class="oitems__row">
                        <span class="oitems__qty" aria-hidden="true">{{ localized_number($item->quantity) }}×</span>
                        <div class="oitems__main">
                            <strong>{{ $item->product_name }}</strong>
                            <small class="muted">
                                {{ localized_number($item->quantity) }} × {{ money($item->unit_price) }}
                                @if (\App\Support\Money::of($item->unit_discount)->isPositive())
                                    <s>{{ money($item->unit_regular_price) }}</s>
                                @endif
                            </small>
                        </div>
                        <strong class="oitems__total">{{ money($item->line_total) }}</strong>
                    </li>
                @endforeach
            </ul>
            <dl class="sum">
                <div><dt>{{ __('user::account.orders.subtotal') }}</dt><dd>{{ money($order->subtotal) }}</dd></div>
                @if ($discount->isPositive())
                    <div><dt>{{ __('user::account.orders.discount') }}</dt><dd class="sum__save">-{{ money($order->discount_total) }}</dd></div>
                @endif
                <div><dt>{{ __('user::account.orders.delivery_fee') }}</dt><dd>{{ money($order->delivery_fee) }}</dd></div>
                <div class="sum__total"><dt>{{ __('user::account.orders.total') }}</dt><dd>{{ money($order->grand_total) }}</dd></div>
                @if ($paid->isPositive())
                    <div><dt>{{ __('user::account.orders.paid') }}</dt><dd>{{ money($paid->toDecimal()) }}</dd></div>
                    @if ($due->isPositive())
                        <div><dt><strong>{{ __('user::account.orders.amount_due') }}</strong></dt><dd>{{ money($due->toDecimal()) }}</dd></div>
                    @endif
                @endif
            </dl>
        </section>

        <div class="acc-stack">
            <section class="acc-card" aria-labelledby="delivery-title" data-enter>
                <h2 class="acc-h" id="delivery-title">{{ __('user::account.orders.delivery') }}</h2>
                <address class="addr__body">
                    <strong>{{ $order->customer_name }}</strong>
                    <span>{{ $order->customer_phone }}</span>
                    <span>{{ $order->customer_address }}</span>
                    @if ($order->zoneLabel())<span class="muted">{{ $order->zoneLabel() }}</span>@endif
                </address>
                <dl class="kv">
                    <div><dt>{{ __('user::account.orders.payment') }}</dt><dd>{{ $order->paymentMethodLabel() }}</dd></div>
                    @if ($order->customer_note)
                        <div><dt>{{ __('user::account.orders.your_note') }}</dt><dd>{{ $order->customer_note }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="acc-card acc-card--glow" aria-labelledby="tracking-title" data-enter>
                <h2 class="acc-h" id="tracking-title"><x-storefront::icon name="truck" :size="20" /> {{ __('user::account.orders.tracking') }}</h2>
                @if ($courier)
                    <dl class="kv">
                        <div><dt>{{ __('user::account.orders.courier') }}</dt><dd>{{ $courier['provider'] }}</dd></div>
                        @if (! empty($courier['tracking_code']))
                            <div><dt>{{ __('user::account.orders.tracking_code') }}</dt><dd><strong>{{ $courier['tracking_code'] }}</strong></dd></div>
                        @endif
                        @if (! empty($courier['status']))
                            <div><dt>{{ __('user::account.orders.courier_status') }}</dt><dd>{{ $courier['status'] }}</dd></div>
                        @endif
                    </dl>
                    @if (! empty($courier['tracking_url']))
                        <a href="{{ $courier['tracking_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn--aurora btn--block" data-magnetic>{{ __('user::account.orders.track_with', ['courier' => $courier['provider']]) }} <x-storefront::icon name="external" :size="16" /></a>
                    @endif
                @else
                    <p class="muted">{{ __('user::account.orders.courier_pending') }}</p>
                @endif
                @if (Route::has('shop.track'))
                    <a href="{{ $order->trackingUrl() }}" class="acc-link">{{ __('user::account.orders.public_tracking') }} <x-storefront::icon name="arrow-right" :size="16" /></a>
                @endif
            </section>

            @if ($history->isNotEmpty())
                <section class="acc-card" aria-labelledby="history-title" data-enter>
                    <h2 class="acc-h" id="history-title">{{ __('user::account.orders.history') }}</h2>
                    <div class="tl" data-timeline-draw>
                        <span class="tl__line" aria-hidden="true"></span>
                        <ol class="timeline">
                            @foreach ($history as $entry)
                                <li class="timeline__item" style="--i: {{ $loop->index }}">
                                    <span class="timeline__dot" aria-hidden="true"></span>
                                    <strong>{{ $entry->to_status->label() }}</strong>
                                    <span class="muted">{{ localized_date($entry->created_at, 'd M Y, h:i A') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection
