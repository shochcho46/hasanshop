@extends('order::layouts.shop')

@section('title', __('order::track.show_title', ['number' => $order->order_number]))
@section('page', 'track')

@php
    $happyPath = ['pending', 'confirmed', 'shipped', 'delivered'];
@endphp

@section('content')
    <div class="flow wrap">
        <header class="flow__head flow-hero has-backdrop">
            <x-storefront::backdrop />
            <x-storefront::breadcrumbs :items="[__('order::track.breadcrumb') => route('shop.track.lookup'), $order->order_number => null]" />
            <h1 class="flow__title" data-split>{{ __('order::track.heading', ['number' => $order->order_number]) }}</h1>
            <p class="flow__lead">
                <span class="badge badge--{{ $order->status->color() }} badge--lg">{{ $order->status->label() }}</span>
                {{ __('order::track.placed', ['date' => localized_date($order->created_at, 'd M Y, h:i A')]) }}
            </p>
        </header>

        <div class="flow__grid">
            <div class="flow__main">
                @if (in_array($order->status->value, $happyPath, true))
                    <ol class="progress" aria-label="{{ __('order::track.delivery_progress') }}">
                        @foreach ($happyPath as $i => $status)
                            @php($done = array_search($order->status->value, $happyPath, true) >= $i)
                            <li class="progress__step {{ $done ? 'is-done' : '' }} {{ $order->status->value === $status ? 'is-current' : '' }}" style="--i: {{ $i }}">
                                <span class="progress__dot" aria-hidden="true"></span>
                                <span>{{ \Modules\Order\Enums\OrderStatus::from($status)->label() }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

                <section class="panel" aria-labelledby="timeline-title">
                    <h2 class="panel__title" id="timeline-title">{{ __('order::track.progress') }}</h2>
                    <div class="tl" data-timeline-draw>
                        <span class="tl__line" aria-hidden="true"></span>
                        <ol class="timeline" data-timeline>
                            @foreach ($timeline as $step)
                                <li class="timeline__item" style="--i: {{ $loop->index }}">
                                    <span class="timeline__dot" aria-hidden="true"></span>
                                    <strong>{{ $step['label'] }}</strong>
                                    <span class="muted">{{ localized_date($step['at'], 'd M Y, h:i A') }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>

                @if ($shipment)
                    <section class="panel" aria-labelledby="courier-title">
                        <h2 class="panel__title" id="courier-title">{{ __('order::track.courier') }}</h2>
                        <p>{{ ucfirst($shipment['provider']) }}
                            @if ($shipment['tracking_code']) · {{ __('order::track.tracking_code') }} <strong>{{ $shipment['tracking_code'] }}</strong>@endif
                            @if ($shipment['status']) · {{ ucfirst(str_replace('_', ' ', $shipment['status'])) }}@endif
                        </p>
                        @if ($shipment['tracking_url'])
                            <a class="btn btn--primary" href="{{ $shipment['tracking_url'] }}" target="_blank" rel="noopener">{{ __('order::track.track_with_courier') }} <x-storefront::icon name="external" :size="16" /></a>
                        @endif
                    </section>
                @endif

                <section class="panel" aria-labelledby="titems">
                    <h2 class="panel__title" id="titems">{{ __('order::track.items') }}</h2>
                    @include('order::partials.items', ['order' => $order])
                </section>
            </div>

            <aside class="summary" aria-labelledby="tdetails">
                <h2 class="summary__title" id="tdetails">{{ __('order::track.details') }}</h2>
                <dl class="sum">
                    <div><dt>{{ __('order::track.mobile') }}</dt><dd>{{ $order->maskedPhone() }}</dd></div>
                    @if ($order->zoneLabel())<div><dt>{{ __('order::track.area') }}</dt><dd>{{ $order->zoneLabel() }}</dd></div>@endif
                    <div><dt>{{ __('order::track.payment') }}</dt><dd>{{ $order->paymentMethodLabel() }}</dd></div>
                    <div><dt>{{ __('order::track.payment_status') }}</dt><dd><span class="badge badge--{{ $order->payment_status->color() }}">{{ $order->payment_status->label() }}</span></dd></div>
                </dl>
                @include('order::partials.totals', ['order' => $order])
            </aside>
        </div>
    </div>
@endsection
