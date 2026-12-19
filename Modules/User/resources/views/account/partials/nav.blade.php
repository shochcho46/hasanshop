{{-- Account navigation: sticky left rail (desktop), sticky horizontal pill tabs (mobile). The .acc-nav__ink indicator
     is positioned by the motion layer (pages/account.js); without it the active item is styled by CSS alone. --}}
@php
    $items = [
        ['route' => 'account.dashboard', 'match' => 'account.dashboard', 'icon' => 'grid', 'label' => __('user::account.nav.overview')],
        ['route' => 'account.orders.index', 'match' => 'account.orders.*', 'icon' => 'bag', 'label' => __('user::account.nav.orders')],
        ['route' => 'account.addresses.index', 'match' => 'account.addresses.*', 'icon' => 'pin', 'label' => __('user::account.nav.addresses')],
        ['route' => 'account.profile.edit', 'match' => 'account.profile.*', 'icon' => 'user', 'label' => __('user::account.nav.profile')],
        ['route' => 'account.phone.show', 'match' => 'account.phone.*', 'icon' => 'phone', 'label' => __('user::account.nav.phone')],
        ['route' => 'account.password.edit', 'match' => 'account.password.*', 'icon' => 'lock', 'label' => __('user::account.nav.password')],
    ];
@endphp
<nav class="acc-nav" aria-label="{{ __('user::account.nav.label') }}" data-acc-nav>
    <ul class="acc-nav__list" data-lenis-prevent>
        <li class="acc-nav__ink" aria-hidden="true"></li>
        @foreach ($items as $item)
            @if (Route::has($item['route']))
                @php($active = request()->routeIs($item['match']))
                <li>
                    <a href="{{ route($item['route']) }}" class="acc-nav__link {{ $active ? 'is-active' : '' }}" @if ($active) aria-current="page" @endif>
                        <x-storefront::icon :name="$item['icon']" :size="18" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endif
        @endforeach
        <li class="acc-nav__logout">
            <form method="POST" action="{{ route('account.logout') }}">
                @csrf
                <button type="submit" class="acc-nav__link acc-nav__link--danger"><x-storefront::icon name="logout" :size="18" /><span>{{ __('user::account.nav.logout') }}</span></button>
            </form>
        </li>
    </ul>
</nav>
