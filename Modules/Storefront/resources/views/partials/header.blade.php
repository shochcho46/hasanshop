@php
    $accountUrl = $shop['user'] && Route::has('account.dashboard') ? route('account.dashboard') : route('login');
@endphp
<header class="hdr" data-header>
    <div class="hdr__inner wrap">
        <a class="brand" href="{{ route('home') }}" aria-label="{{ __('storefront::shop.home_label', ['store' => $shop['name']]) }}">
            @if ($shop['logo'])
                <img class="brand__logo" src="{{ $shop['logo'] }}" alt="" height="36" width="120">
            @else
                <span class="brand__mark" aria-hidden="true"></span>
            @endif
            <span class="brand__name">{{ $shop['name'] }}</span>
        </a>

        <nav class="nav" aria-label="{{ __('storefront::shop.nav_main') }}">
            <a class="nav__link {{ request()->routeIs('shop.index') ? 'is-active' : '' }}" href="{{ route('shop.index') }}">{{ __('storefront::shop.shop') }}</a>
            @if ($shop['categories']->isNotEmpty())
                <details class="mega" data-mega>
                    <summary class="nav__link">{{ __('storefront::shop.categories') }} <x-storefront::icon name="chevron-down" :size="16" /></summary>
                    <div class="mega__panel">
                        <div class="mega__grid">
                            @foreach ($shop['categories']->take(12) as $category)
                                <a class="mega__item" href="{{ route('shop.category', $category->slug) }}">
                                    <span class="mega__dot mega__dot--{{ $loop->index % 5 }}" aria-hidden="true"></span>
                                    <span>{{ $category->tr('name') }}<small>{{ trans_choice('storefront::shop.items_count', $category->products_count, ['count' => localized_number($category->products_count)]) }}</small></span>
                                </a>
                            @endforeach
                        </div>
                        <a class="mega__all" href="{{ route('shop.index') }}">{{ __('storefront::shop.browse_everything') }} <x-storefront::icon name="arrow-right" :size="16" /></a>
                    </div>
                </details>
            @endif
            <a class="nav__link {{ request()->routeIs('shop.track*') ? 'is-active' : '' }}" href="{{ route('shop.track.lookup') }}">{{ __('storefront::shop.track_order') }}</a>
        </nav>

        <form class="search" role="search" method="GET" action="{{ route('shop.search') }}" data-search>
            <label class="sr-only" for="hdr-search">{{ __('storefront::shop.search_label') }}</label>
            <x-storefront::icon name="search" :size="18" class="search__icon" />
            <input id="hdr-search" class="search__input" type="search" name="q" value="{{ request()->routeIs('shop.search') ? request('q') : '' }}"
                   placeholder="{{ __('storefront::shop.search_placeholder') }}" autocomplete="off" maxlength="100"
                   role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="hdr-search-list">
            <div class="search__panel" id="hdr-search-list" role="listbox" aria-label="{{ __('storefront::shop.suggestions') }}" hidden></div>
        </form>

        <div class="hdr__actions">
            <x-locale-switcher class="hdr__lang" />
            <x-locale-switcher variant="toggle" class="hdr__lang hdr__lang--compact" />
            <a class="iconbtn" href="{{ $accountUrl }}" aria-label="{{ $shop['user'] ? __('storefront::shop.my_account') : __('storefront::shop.log_in') }}">
                <x-storefront::icon name="user" />
            </a>
            <a class="iconbtn iconbtn--cart" href="{{ route('shop.cart.index') }}" data-cart-open aria-label="{{ trans_choice('storefront::shop.cart_label', $shop['cartCount'], ['count' => localized_number($shop['cartCount'])]) }}">
                <x-storefront::icon name="bag" />
                <span class="badge {{ $shop['cartCount'] > 0 ? '' : 'is-empty' }}" data-cart-count aria-hidden="true">{{ localized_number($shop['cartCount']) }}</span>
            </a>
        </div>
    </div>
</header>
