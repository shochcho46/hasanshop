{{--
    Sidebar shown by layouts.app when a storefront customer (guard "web") is signed in. Customers
    normally use the account area (user::layouts.account); this keeps the legacy layout usable and
    free of AdminLTE demo links.
--}}
@php
    $storeName = function_exists('setting') ? (string) setting('general.store_name', config('app.name')) : config('app.name');
    $links = [
        ['route' => 'account.dashboard', 'match' => 'account.dashboard', 'icon' => 'bi-grid-1x2', 'label' => __('admin::layout.customer.overview')],
        ['route' => 'account.orders.index', 'match' => 'account.orders.*', 'icon' => 'bi-bag', 'label' => __('admin::layout.customer.my_orders')],
        ['route' => 'account.addresses.index', 'match' => 'account.addresses.*', 'icon' => 'bi-geo-alt', 'label' => __('admin::layout.customer.addresses')],
        ['route' => 'account.profile.edit', 'match' => 'account.profile.*', 'icon' => 'bi-person', 'label' => __('admin::layout.customer.profile')],
        ['route' => 'account.password.edit', 'match' => 'account.password.*', 'icon' => 'bi-shield-lock', 'label' => __('admin::layout.customer.password')],
    ];
@endphp
<aside class="app-sidebar shadow" data-bs-theme="dark" aria-label="{{ __('admin::layout.customer.account_navigation') }}">
    <div class="sidebar-brand">
        <a href="{{ Route::has('home') ? route('home') : '#' }}" class="brand-link">
            <span class="brand-mark" aria-hidden="true">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($storeName, 0, 1)) }}</span>
            <span class="brand-text">{{ $storeName }}<span class="brand-sub">{{ __('admin::layout.customer.my_account') }}</span></span>
        </a>
    </div>
    <div class="sidebar-wrapper">
        <nav class="mt-1">
            <ul class="nav sidebar-menu flex-column" role="menu">
                @foreach ($links as $link)
                    @if (Route::has($link['route']))
                        <li class="nav-item">
                            <a href="{{ route($link['route']) }}" class="nav-link {{ request()->routeIs($link['match']) ? 'active' : '' }}">
                                <i class="nav-icon bi {{ $link['icon'] }}"></i>
                                <p>{{ $link['label'] }}</p>
                            </a>
                        </li>
                    @endif
                @endforeach
                @if (Route::has('home'))
                    <li class="nav-header">{{ __('admin::layout.customer.shop') }}</li>
                    <li class="nav-item">
                        <a href="{{ route('home') }}" class="nav-link"><i class="nav-icon bi bi-shop"></i><p>{{ __('admin::layout.customer.continue_shopping') }}</p></a>
                    </li>
                @endif
            </ul>
        </nav>
    </div>
</aside>
