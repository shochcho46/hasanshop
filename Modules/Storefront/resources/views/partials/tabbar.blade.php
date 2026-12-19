{{-- Mobile bottom tab bar (hidden from 1024px). --}}
@php($accountUrl = $shop['user'] && Route::has('account.dashboard') ? route('account.dashboard') : route('login'))
<nav class="tabbar" aria-label="{{ __('storefront::shop.quick_nav') }}">
    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-active' : '' }}" @if (request()->routeIs('home')) aria-current="page" @endif><x-storefront::icon name="home" /><span>{{ __('storefront::shop.tab_home') }}</span></a>
    <a href="{{ route('shop.index') }}" class="{{ request()->routeIs('shop.index', 'shop.category', 'shop.product') ? 'is-active' : '' }}"><x-storefront::icon name="grid" /><span>{{ __('storefront::shop.tab_shop') }}</span></a>
    <a href="{{ route('shop.search') }}" class="{{ request()->routeIs('shop.search') ? 'is-active' : '' }}"><x-storefront::icon name="search" /><span>{{ __('storefront::shop.tab_search') }}</span></a>
    <a href="{{ route('shop.cart.index') }}" class="{{ request()->routeIs('shop.cart.*', 'shop.checkout') ? 'is-active' : '' }}" data-cart-open>
        <span class="tabbar__icon"><x-storefront::icon name="bag" /><span class="badge {{ $shop['cartCount'] > 0 ? '' : 'is-empty' }}" data-cart-count aria-hidden="true">{{ localized_number($shop['cartCount']) }}</span></span><span>{{ __('storefront::shop.tab_cart') }}</span>
    </a>
    <a href="{{ $accountUrl }}" class="{{ request()->is('account*') ? 'is-active' : '' }}"><x-storefront::icon name="user" /><span>{{ __('storefront::shop.tab_account') }}</span></a>
</nav>
