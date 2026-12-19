@extends('order::layouts.shop')

@section('title', __('order::checkout.order_title', ['number' => $order->order_number]))
@section('page', 'success')

@php
    $showSignup = $order->isGuestOrder() && ! auth('web')->check()
        && \Modules\User\Services\CustomerService::registrationEnabled() && Route::has('registration');
@endphp

@section('content')
    <div class="flow wrap">
        <section class="celebrate has-backdrop" data-confetti aria-labelledby="success-title">
            <x-storefront::backdrop tone="dark" />
            <div class="celebrate__check" aria-hidden="true"><x-storefront::icon name="check" :size="40" /></div>
            <h1 class="celebrate__title" id="success-title" data-split>{{ __('order::checkout.thank_you') }}</h1>
            <p class="celebrate__num ticket" data-enter="flip"><span class="ticket__label">{{ __('order::checkout.order_number') }}</span> <strong>{{ $order->order_number }}</strong></p>
            <p class="celebrate__sub" data-enter>{{ __('order::checkout.we_will_call', ['phone' => $order->maskedPhone()]) }}</p>
        </section>

        @if ($order->payment_status === \Modules\Order\Enums\PaymentStatus::Pending)
            <div class="alert alert--warn" role="status">
                {{ __('order::checkout.payment_incomplete') }}
                @if (Route::has('shop.payment.show'))
                    <a href="{{ route('shop.payment.show', $order->tracking_token) }}">{{ __('order::checkout.complete_payment') }}</a>
                @endif
            </div>
        @endif

        <div class="flow__grid">
            <div class="flow__main" data-enter="children">
                <section class="panel" aria-labelledby="track-title">
                    <h2 class="panel__title" id="track-title">{{ __('order::checkout.track_any_time') }}</h2>
                    <div class="copyfield">
                        <label class="sr-only" for="tracking-link">{{ __('order::checkout.tracking_link') }}</label>
                        <input class="input" id="tracking-link" type="text" readonly value="{{ $order->trackingUrl() }}">
                        <button type="button" class="btn btn--ghost" data-copy="#tracking-link" data-copied-text="{{ __('order::checkout.copied') }}"><x-storefront::icon name="copy" :size="16" /> <span>{{ __('order::checkout.copy') }}</span></button>
                    </div>
                    <p class="muted">{{ __('order::checkout.share_warning') }}</p>
                    <a class="btn btn--primary" href="{{ $order->trackingUrl() }}" data-magnetic>{{ __('order::checkout.track_order') }} <x-storefront::icon name="arrow-right" :size="16" /></a>
                </section>

                <section class="panel" aria-labelledby="items-title">
                    <h2 class="panel__title" id="items-title">{{ __('order::checkout.items') }}</h2>
                    @include('order::partials.items', ['order' => $order])
                </section>

                @if ($showSignup)
                    <section class="panel panel--aurora" aria-labelledby="signup-title">
                        <h2 class="panel__title" id="signup-title">{{ __('order::checkout.signup_title') }}</h2>
                        <p>{{ __('order::checkout.signup_body') }}</p>
                        <a class="btn btn--light" href="{{ route('registration') }}">{{ __('order::checkout.create_account') }}</a>
                    </section>
                @endif
            </div>

            <aside class="summary" aria-labelledby="totals-title">
                <h2 class="summary__title" id="totals-title">{{ __('order::checkout.payment') }}</h2>
                <p class="paymeta">{{ __('order::checkout.payment_method_value') }} <strong>{{ $order->paymentMethodLabel() }}</strong>
                    <span class="badge badge--{{ $order->payment_status->color() }}">{{ $order->payment_status->label() }}</span></p>
                @include('order::partials.totals', ['order' => $order])
                <a class="btn btn--ghost btn--block" href="{{ route('shop.index') }}">{{ __('order::checkout.continue_shopping') }}</a>
            </aside>
        </div>
    </div>
@endsection
