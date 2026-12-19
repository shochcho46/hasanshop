{{--
    Storefront layout ("Aurora Bazaar").
    Sections: title, meta_description, body_class, main_class, page (data-page), content, inline_flash (set it when
              the page shows session('message') itself, e.g. the account area, to skip the toast).
    Stacks:   meta (OG / JSON-LD), head, scripts.
    $shop comes from Modules\Storefront\View\Composers\ShopLayoutComposer.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    @include('storefront::partials.head', ['favicon' => $shop['favicon']])
    <title>@hasSection('title')@yield('title') · {{ $shop['name'] }}@else{{ $shop['name'] }}@endif</title>
    <meta name="description" content="@yield('meta_description', \Illuminate\Support\Str::limit($shop['announcement'] ?: __('storefront::shop.meta_default', ['store' => $shop['name']]), 155))">
    @stack('meta')
    @stack('head')
</head>
<body class="sf @yield('body_class')" data-page="@yield('page', 'default')">
<a class="skip-link" href="#main">{{ __('storefront::shop.skip_to_content') }}</a>

@if ($shop['announcement'])
    <div class="announce" role="note">
        <div class="announce__track" data-marquee>
            @for ($i = 0; $i < 4; $i++)
                <span @if ($i > 0) aria-hidden="true" @endif><x-storefront::icon name="sparkle" :size="14" /> {{ $shop['announcement'] }}</span>
            @endfor
        </div>
    </div>
@endif

@include('storefront::partials.header')

<main id="main" class="@yield('main_class', 'page')" tabindex="-1">
    @yield('content')
</main>

@include('storefront::partials.footer')
@include('storefront::partials.tabbar')
@include('storefront::partials.cart-drawer')

<div class="toasts" id="toasts" role="status" aria-live="polite" aria-atomic="false">
    @if (session('message') && ! View::hasSection('inline_flash'))
        <div class="toast toast--{{ in_array(session('alert-type'), ['error', 'warning', 'info'], true) ? session('alert-type') : 'success' }}" data-toast>
            <span>{{ session('message') }}</span>
            <button type="button" class="toast__close" data-toast-close aria-label="{{ __('storefront::shop.dismiss') }}"><x-storefront::icon name="close" :size="16" /></button>
        </div>
    @endif
</div>

@php
    $sfConfig = [
        'currency' => (string) setting('general.currency_symbol', '৳'),
        'routes' => [
            'cart' => route('shop.cart.index'),
            'cartSummary' => route('shop.cart.summary'),
            'cartItems' => route('shop.cart.items.store'),
            'cartItem' => url('cart/items'),
            'checkout' => Route::has('shop.checkout') ? route('shop.checkout') : null,
            'suggest' => route('shop.search.suggest'),
            'search' => route('shop.search'),
            'shop' => route('shop.index'),
            'product' => url('product'),
        ],
        // Bangla i18n: JS strings and the locale (env.js converts display digits when locale is bn).
        'locale' => app()->getLocale(),
        'i18n' => trans('storefront::js'),
    ];
@endphp
<script type="application/json" id="sf-config">{!! json_encode($sfConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@stack('scripts')
</body>
</html>
