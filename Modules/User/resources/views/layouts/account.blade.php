{{--
    Customer account layout (parallax upgrade): extends the storefront shell (same header, footer, mobile tab
    bar, cart drawer, toasts and motion layer), so there is no Bootstrap or icon-font CDN on customer pages.
    Desktop: a sticky left rail. Mobile: sticky horizontal pill tabs with a gliding indicator.
    Sections: title, account (the page body; `content` belongs to the storefront layout), optional acc_hero
    ('lg' on the overview) and acc_lead (hero sub-line). Flash messages render inline here, not as toasts.
    Styles: resources/storefront/css/account.css. Motion: resources/storefront/js/pages/account.js.
--}}
@extends('storefront::layouts.shop')

@php
    $accountUser = auth()->user();
    $firstName = \Illuminate\Support\Str::of((string) $accountUser?->name)->trim()->before(' ')->toString() ?: __('user::account.there');
    $initials = collect(preg_split('/\s+/u', trim((string) $accountUser?->name)) ?: [])->filter()->take(2)
        ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))->implode('') ?: 'U';
@endphp

@section('page', 'account')
@section('body_class', 'is-account')
@section('main_class', 'page page--account')
@section('inline_flash', '1')
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <section class="acc-hero has-backdrop {{ trim($__env->yieldContent('acc_hero')) === 'lg' ? 'acc-hero--lg' : '' }}" aria-label="{{ __('user::account.account') }}">
        <x-storefront::backdrop tone="dark" />
        <div class="wrap acc-hero__inner">
            <span class="acc-hero__avatar" aria-hidden="true" data-enter="pop"><span>{{ $initials }}</span></span>
            <div class="acc-hero__text">
                <p class="acc-hero__hello">{{ __('user::account.hi', ['name' => $firstName]) }} <span aria-hidden="true">👋</span></p>
                <h1 class="acc-hero__title" data-split>@yield('title', __('user::account.my_account'))</h1>
                <p class="acc-hero__meta" data-enter>
                    @hasSection('acc_lead')
                        @yield('acc_lead')
                    @else
                        <span>{{ $accountUser?->phone }}</span>@if ($accountUser?->email)<span aria-hidden="true"> · </span><span>{{ $accountUser->email }}</span>@endif
                    @endif
                </p>
            </div>
        </div>
    </section>

    <div class="acc wrap">
        <aside class="acc__aside">
            @include('user::account.partials.nav')
        </aside>
        <div class="acc__main" id="account-content">
            @include('user::account.partials.flash')
            @yield('account')
        </div>
    </div>
@endsection
