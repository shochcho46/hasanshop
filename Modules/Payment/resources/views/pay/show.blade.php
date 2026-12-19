{{-- Online payment / retry page. Phase 10 (Storefront UI) restyles it; keep the routes and form fields. --}}
@extends('order::layouts.shop')

@section('title', __('payment::payment.page.title', ['number' => $order->order_number]))

@section('content')
    <h1>{{ __('payment::payment.page.heading') }}</h1>

    @if ($resultMessage)
        <div class="errors" role="alert">{{ $resultMessage }}</div>
    @endif

    <div class="card">
        <p style="margin-top:0">{{ __('payment::payment.page.order_number') }} <strong>{{ $order->order_number }}</strong></p>
        <p>{{ __('payment::payment.page.amount_to_pay') }} <strong>{{ money($outstanding->toDecimal()) }}</strong>
            <span class="badge">{{ $order->payment_status->label() }}</span></p>

        @if ($canPay)
            @if ($gateway)
                <form method="post" action="{{ route('shop.payment.pay', $order->tracking_token) }}" style="margin-top:12px">
                    @csrf
                    <button type="submit" class="btn btn-block">{{ __('payment::payment.page.pay_with', ['amount' => money($outstanding->toDecimal()), 'gateway' => $gateway->label()]) }}</button>
                </form>
                <p class="muted">{{ __('payment::payment.page.redirect_note', ['gateway' => $gateway->label()]) }}</p>
            @else
                <p class="notice">{{ __('payment::payment.page.unavailable') }}</p>
            @endif

            @if ($canSwitchToCod)
                <form method="post" action="{{ route('shop.payment.cod', $order->tracking_token) }}" style="margin-top:12px">
                    @csrf
                    <button type="submit" class="btn btn-block" style="background:#fff;color:#0E0B16">{{ __('payment::payment.page.switch_to_cod') }}</button>
                </form>
            @endif
        @else
            <p class="notice">{{ __('payment::payment.page.cannot_pay', ['status' => $order->status->label()]) }}</p>
        @endif
    </div>

    <div class="card">
        <h2>{{ __('payment::payment.page.items') }}</h2>
        @include('order::partials.items', ['order' => $order])
        <div style="margin-top:12px">@include('order::partials.totals', ['order' => $order])</div>
    </div>

    <p><a href="{{ $order->trackingUrl() }}">{{ __('payment::payment.page.track') }}</a></p>
@endsection
