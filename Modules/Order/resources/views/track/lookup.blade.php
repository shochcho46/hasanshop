@extends('order::layouts.shop')

@section('title', __('order::track.title'))
@section('page', 'track')

@section('content')
    <div class="flow wrap flow--narrow">
        <header class="flow__head flow-hero has-backdrop">
            <x-storefront::backdrop />
            <x-storefront::breadcrumbs :items="[__('order::track.breadcrumb') => null]" />
            <h1 class="flow__title" data-split>{{ __('order::track.title') }}</h1>
            <p class="flow__lead">{{ __('order::track.lead') }}</p>
        </header>

        <form method="GET" action="{{ route('shop.track.lookup') }}" class="panel" novalidate data-enter>
            @isset($notFound)
                <div class="alert alert--error" role="alert">{{ $notFound }}</div>
            @endisset

            <div class="field @if (isset($errorBag) && $errorBag->has('order_number')) has-error @endif">
                <label class="field__label" for="order_number">{{ __('order::track.order_number') }}</label>
                <input class="input input--lg" type="text" id="order_number" name="order_number" maxlength="32" required placeholder="ORD-202612-00001"
                       value="{{ request('order_number') }}" autocapitalize="characters" @if (isset($errorBag) && $errorBag->has('order_number')) aria-invalid="true" autofocus @endif>
                @if (isset($errorBag) && $errorBag->has('order_number'))<p class="field__error">{{ $errorBag->first('order_number') }}</p>@endif
            </div>

            <div class="field @if (isset($errorBag) && $errorBag->has('phone')) has-error @endif">
                <label class="field__label" for="phone">{{ __('order::track.phone') }}</label>
                <input class="input input--lg" type="tel" id="phone" name="phone" maxlength="20" required inputmode="tel" placeholder="01XXXXXXXXX"
                       value="{{ request('phone') }}" @if (isset($errorBag) && $errorBag->has('phone')) aria-invalid="true" @endif>
                @if (isset($errorBag) && $errorBag->has('phone'))<p class="field__error">{{ $errorBag->first('phone') }}</p>@endif
            </div>

            <button type="submit" class="btn btn--primary btn--lg btn--block">{{ __('order::track.find') }}</button>
        </form>
    </div>
@endsection
