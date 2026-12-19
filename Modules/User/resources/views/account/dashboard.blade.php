@extends('user::layouts.account')

@section('title', __('user::account.dashboard.title'))
@section('acc_hero', 'lg')
@section('acc_lead')
    <span>{{ __('user::account.dashboard.lead', ['name' => $user->name]) }}</span>
@endsection

@php
    $latest = $recentOrders->first();
    $stats = $stats ?? ['inProgress' => 0, 'delivered' => 0, 'spent' => '0.00'];
@endphp

@section('account')
    @if (! $user->phone_verified_at)
        <div class="acc-alert acc-alert--warning acc-alert--action" role="status" data-enter>
            <span class="acc-alert__icon" aria-hidden="true"><x-storefront::icon name="phone" :size="18" /></span>
            <span>{{ __('user::account.dashboard.verify_prompt') }}</span>
            <a href="{{ route('account.phone.show') }}" class="btn btn--primary btn--sm">{{ __('user::account.dashboard.verify_now') }}</a>
        </div>
    @elseif ($claimableCount > 0)
        <div class="acc-alert acc-alert--info acc-alert--action" role="status" data-enter>
            <span class="acc-alert__icon" aria-hidden="true"><x-storefront::icon name="link" :size="18" /></span>
            <span>{{ trans_choice('user::account.dashboard.claimable', $claimableCount, ['count' => localized_number($claimableCount), 'phone' => $user->phone]) }}</span>
            <form method="POST" action="{{ route('account.orders.claim') }}" data-submit-lock>
                @csrf
                <button type="submit" class="btn btn--primary btn--sm">{{ __('user::account.dashboard.link_orders') }}</button>
            </form>
        </div>
    @endif

    <section class="stats" aria-label="{{ __('user::account.dashboard.summary') }}" data-enter="children">
        <a href="{{ route('account.orders.index') }}" class="stat stat--violet">
            <span class="stat__icon" aria-hidden="true"><x-storefront::icon name="bag" :size="20" /></span>
            <span class="stat__label">{{ __('user::account.dashboard.orders') }}</span>
            <strong class="stat__value" data-count="{{ $orderCount }}" data-count-format="int">{{ localized_number($orderCount) }}</strong>
        </a>
        <a href="{{ route('account.orders.index') }}" class="stat stat--saffron">
            <span class="stat__icon" aria-hidden="true"><x-storefront::icon name="truck" :size="20" /></span>
            <span class="stat__label">{{ __('user::account.dashboard.in_progress') }}</span>
            <strong class="stat__value" data-count="{{ $stats['inProgress'] }}" data-count-format="int">{{ localized_number($stats['inProgress']) }}</strong>
        </a>
        <a href="{{ route('account.orders.index') }}" class="stat stat--teal">
            <span class="stat__icon" aria-hidden="true"><x-storefront::icon name="check" :size="20" /></span>
            <span class="stat__label">{{ __('user::account.dashboard.delivered') }}</span>
            <strong class="stat__value" data-count="{{ $stats['delivered'] }}" data-count-format="int">{{ localized_number($stats['delivered']) }}</strong>
        </a>
        <div class="stat stat--magenta">
            <span class="stat__icon" aria-hidden="true"><x-storefront::icon name="wallet" :size="20" /></span>
            <span class="stat__label">{{ __('user::account.dashboard.total_spent') }} <small>{{ __('user::account.dashboard.delivered_note') }}</small></span>
            <strong class="stat__value" data-count="{{ $stats['spent'] }}">{{ money($stats['spent']) }}</strong>
        </div>
    </section>

    <div class="acc-grid">
        <div class="acc-stack">
            @if ($latest)
                <section aria-labelledby="latest-order" data-enter>
                    <h2 class="acc-h" id="latest-order">{{ __('user::account.dashboard.latest_order') }}</h2>
                    @include('user::account.partials.order-card', ['order' => $latest])
                </section>
            @endif

            <section class="acc-card" aria-labelledby="recent-orders" data-enter>
                <header class="acc-card__head">
                    <h2 class="acc-h" id="recent-orders">{{ __('user::account.dashboard.recent_orders') }}</h2>
                    <a href="{{ route('account.orders.index') }}" class="acc-link">{{ __('user::account.dashboard.all_orders') }} <x-storefront::icon name="arrow-right" :size="16" /></a>
                </header>
                @if ($recentOrders->isEmpty())
                    @include('user::account.partials.no-orders')
                @else
                    @include('user::account.partials.order-table', ['orders' => $recentOrders])
                @endif
            </section>
        </div>

        <div class="acc-stack">
            <section class="acc-card" aria-labelledby="quick-actions" data-enter>
                <h2 class="acc-h" id="quick-actions">{{ __('user::account.dashboard.quick_actions') }}</h2>
                <ul class="quick" data-enter="children">
                    <li><a href="{{ route('shop.index') }}" class="quick__item" data-magnetic><x-storefront::icon name="sparkle" :size="20" /><span>{{ __('user::account.dashboard.shop_now') }}</span></a></li>
                    <li><a href="{{ route('shop.track.lookup') }}" class="quick__item" data-magnetic><x-storefront::icon name="truck" :size="20" /><span>{{ __('user::account.dashboard.track_order') }}</span></a></li>
                    <li><a href="{{ route('account.addresses.create') }}" class="quick__item" data-magnetic><x-storefront::icon name="pin" :size="20" /><span>{{ __('user::account.dashboard.add_address') }}</span></a></li>
                    <li><a href="{{ route('account.profile.edit') }}" class="quick__item" data-magnetic><x-storefront::icon name="user" :size="20" /><span>{{ __('user::account.dashboard.edit_profile') }}</span></a></li>
                </ul>
            </section>

            <section aria-labelledby="default-address" data-enter>
                <header class="acc-card__head">
                    <h2 class="acc-h" id="default-address">{{ __('user::account.dashboard.default_address') }}</h2>
                    <a href="{{ route('account.addresses.index') }}" class="acc-link">{{ __('user::account.dashboard.manage') }} <x-storefront::icon name="arrow-right" :size="16" /></a>
                </header>
                @if ($defaultAddress)
                    @include('user::account.partials.address-card', ['address' => $defaultAddress, 'actions' => false])
                @else
                    <div class="acc-card acc-card--empty">
                        <p class="muted">{{ __('user::account.dashboard.no_address') }}</p>
                        <a href="{{ route('account.addresses.create') }}" class="btn btn--primary btn--sm"><x-storefront::icon name="plus" :size="16" /> {{ __('user::account.dashboard.add_address') }}</a>
                    </div>
                @endif
            </section>

            <a href="{{ route('account.phone.show') }}" class="acc-card mobile-tile {{ $user->phone_verified_at ? 'is-verified' : '' }}" data-enter>
                <span class="mobile-tile__icon" aria-hidden="true"><x-storefront::icon :name="$user->phone_verified_at ? 'badge-check' : 'alert'" :size="22" /></span>
                <span class="mobile-tile__text">
                    <strong>{{ $user->phone }}</strong>
                    <small>{{ $user->phone_verified_at ? __('user::account.dashboard.mobile_verified') : __('user::account.dashboard.mobile_not_verified') }} · {{ trans_choice('user::account.dashboard.saved_addresses', $addressCount, ['count' => localized_number($addressCount)]) }}</small>
                </span>
                <x-storefront::icon name="arrow-right" :size="16" />
            </a>
        </div>
    </div>
@endsection
