{{--
    Admin sidebar (phase 11). Twelve sections, each gated by @can and by Route::has() so a missing
    module never breaks the menu. Active state is matched by route name. $adminBrand and
    $pendingOrdersCount come from Modules\Admin\View\AdminLayoutComposer.
--}}
@php
    $brand = $adminBrand ?? ['name' => config('app.name'), 'logo_url' => null, 'initials' => 'HS'];
    $pending = (int) ($pendingOrdersCount ?? 0);
    $settingGroups = [];
    if (class_exists(\Modules\Setting\Support\SettingSchema::class)) {
        foreach (\Modules\Setting\Support\SettingSchema::groups() as $group) {
            $meta = \Modules\Setting\Support\SettingSchema::groupMeta($group);
            $settingGroups[$group] = ['label' => $meta['label'] ?? \Illuminate\Support\Str::headline($group), 'icon' => $meta['icon'] ?? 'bi bi-sliders'];
        }
    }
    $isActive = fn (string ...$patterns): bool => request()->routeIs(...$patterns);
    $currentSettingsGroup = request()->route('group');
    $canAccessUsers = auth('admin')->user()?->can('roles.manage') ?? false;
@endphp
<aside class="app-sidebar shadow" data-bs-theme="dark" aria-label="{{ __('admin::layout.admin_navigation') }}">
    <div class="sidebar-brand">
        <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : '#' }}" class="brand-link">
            @if ($brand['logo_url'])
                <img src="{{ $brand['logo_url'] }}" alt="" class="brand-image" width="34" height="34">
            @else
                <span class="brand-mark" aria-hidden="true">{{ $brand['initials'] }}</span>
            @endif
            <span class="brand-text">
                {{ $brand['name'] }}
                <span class="brand-sub">{{ __('admin::layout.back_office') }}</span>
            </span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav class="mt-1">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">

                @can('dashboard.view')
                    @if (Route::has('admin.dashboard'))
                        <li class="nav-item">
                            <a href="{{ route('admin.dashboard') }}" class="nav-link {{ $isActive('admin.dashboard') ? 'active' : '' }}" @if ($isActive('admin.dashboard')) aria-current="page" @endif>
                                <i class="nav-icon bi bi-grid-1x2"></i>
                                <p>{{ __('admin::layout.nav.dashboard') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @canany(['products.view', 'categories.view', 'inventory.view'])
                    <li class="nav-header">{{ __('admin::layout.nav.catalog') }}</li>
                @endcanany

                @can('products.view')
                    @if (Route::has('admin.products.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.products.index') }}" class="nav-link {{ $isActive('admin.products.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-box-seam"></i>
                                <p>{{ __('admin::layout.nav.products') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @can('categories.view')
                    @if (Route::has('admin.categories.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.categories.index') }}" class="nav-link {{ $isActive('admin.categories.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-tags"></i>
                                <p>{{ __('admin::layout.nav.categories') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @can('inventory.view')
                    @if (Route::has('admin.inventory.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.inventory.index') }}" class="nav-link {{ $isActive('admin.inventory.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-boxes"></i>
                                <p>{{ __('admin::layout.nav.inventory') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @canany(['orders.view', 'customers.view', 'courier.view', 'payments.view'])
                    <li class="nav-header">{{ __('admin::layout.nav.sales') }}</li>
                @endcanany

                @can('orders.view')
                    @if (Route::has('admin.orders.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.orders.index') }}" class="nav-link {{ $isActive('admin.orders.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-bag-check"></i>
                                <p>{{ __('admin::layout.nav.orders') }}
                                    @if ($pending > 0)
                                        <span class="nav-badge badge" title="{{ trans_choice('admin::layout.pending_orders_title', $pending, ['count' => localized_number($pending)]) }}" data-pending-orders="{{ $pending }}">{{ $pending > 99 ? bn_digits('99').'+' : localized_number($pending) }}</span>
                                    @endif
                                </p>
                            </a>
                        </li>
                    @endif
                @endcan

                @can('customers.view')
                    @if (Route::has('admin.customers.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.customers.index') }}" class="nav-link {{ $isActive('admin.customers.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-people"></i>
                                <p>{{ __('admin::layout.nav.customers') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @can('courier.view')
                    @if (Route::has('admin.courier.index'))
                        {{-- Courier submenu (links come from the Courier module; each is permission-gated). --}}
                        @php
                            $courierOpen = $isActive('admin.courier.*');
                            $courierLinks = array_filter([
                                ['admin.courier.index', ['admin.courier.index', 'admin.courier.show', 'admin.courier.tracking', 'admin.courier.return-status'], 'bi bi-truck', 'courier::accounts.nav.shipments', 'courier.view'],
                                ['admin.courier.dashboard', ['admin.courier.dashboard', 'admin.courier.parcels'], 'bi bi-speedometer2', 'courier::accounts.nav.dashboard', 'courier.view'],
                                ['admin.courier.bulk.index', ['admin.courier.bulk.*'], 'bi bi-collection', 'courier::accounts.nav.bulk', 'courier.book'],
                                ['admin.courier.returns.index', ['admin.courier.returns.*'], 'bi bi-arrow-return-left', 'courier::accounts.nav.returns', 'courier.view'],
                                ['admin.courier.pickups.create', ['admin.courier.pickups.*'], 'bi bi-box-arrow-up', 'courier::accounts.nav.pickups', 'courier.book'],
                                ['admin.courier.payouts.index', ['admin.courier.payouts.*'], 'bi bi-cash-stack', 'courier::accounts.nav.payouts', 'payments.view'],
                                ['admin.courier.fraud', ['admin.courier.fraud'], 'bi bi-shield-check', 'courier::accounts.nav.fraud', 'courier.view'],
                                ['admin.courier.police-stations', ['admin.courier.police-stations'], 'bi bi-geo-alt', 'courier::accounts.nav.police_stations', 'courier.view'],
                                ['admin.courier.accounts.index', ['admin.courier.accounts.*'], 'bi bi-person-badge', 'courier::accounts.nav.accounts', 'courier.view'],
                            ], fn ($link) => Route::has($link[0]) && (auth('admin')->user()?->can($link[4]) ?? false));
                        @endphp
                        <li class="nav-item {{ $courierOpen ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $courierOpen ? 'active' : '' }}" role="button" aria-expanded="{{ $courierOpen ? 'true' : 'false' }}">
                                <i class="nav-icon bi bi-truck"></i>
                                <p>{{ __('admin::layout.nav.courier') }} <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ($courierLinks as [$courierRoute, $courierPatterns, $courierIcon, $courierLabel])
                                    <li class="nav-item">
                                        <a href="{{ route($courierRoute) }}" class="nav-link {{ $isActive(...$courierPatterns) ? 'active' : '' }}">
                                            <i class="nav-icon {{ $courierIcon }}"></i>
                                            <p>{{ __($courierLabel) }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif
                @endcan

                @can('payments.view')
                    @if (Route::has('admin.payments.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.payments.index') }}" class="nav-link {{ $isActive('admin.payments.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-credit-card"></i>
                                <p>{{ __('admin::layout.nav.payments') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @canany(['expenses.view', 'reports.view'])
                    <li class="nav-header">{{ __('admin::layout.nav.finance') }}</li>
                @endcanany

                @can('expenses.view')
                    @if (Route::has('admin.expenses.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.expenses.index') }}" class="nav-link {{ $isActive('admin.expenses.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-wallet2"></i>
                                <p>{{ __('admin::layout.nav.expenses') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @can('reports.view')
                    @if (Route::has('admin.reports.index'))
                        <li class="nav-item">
                            <a href="{{ route('admin.reports.index') }}" class="nav-link {{ $isActive('admin.reports.*') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-graph-up-arrow"></i>
                                <p>{{ __('admin::layout.nav.reports') }}</p>
                            </a>
                        </li>
                    @endif
                @endcan

                @if (auth('admin')->user()?->can('settings.view') || $canAccessUsers)
                    <li class="nav-header">{{ __('admin::layout.nav.system') }}</li>
                @endif

                @can('settings.view')
                    @if (Route::has('admin.settings.edit') && $settingGroups !== [])
                        @php($settingsOpen = $isActive('admin.settings.*'))
                        <li class="nav-item {{ $settingsOpen ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $settingsOpen ? 'active' : '' }}" role="button" aria-expanded="{{ $settingsOpen ? 'true' : 'false' }}">
                                <i class="nav-icon bi bi-gear"></i>
                                <p>{{ __('admin::layout.nav.settings') }} <i class="nav-arrow bi bi-chevron-right"></i></p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ($settingGroups as $group => $meta)
                                    <li class="nav-item">
                                        <a href="{{ route('admin.settings.edit', $group) }}" class="nav-link {{ $settingsOpen && $currentSettingsGroup === $group ? 'active' : '' }}">
                                            <i class="nav-icon {{ $meta['icon'] }}"></i>
                                            <p>{{ $meta['label'] }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endif
                @endcan

                @if ($canAccessUsers)
                    @php($usersOpen = $isActive('admin.roleIndex', 'admin.roleCreate', 'admin.roleEdit', 'admin.roleWithPermission', 'admin.permissionIndex', 'admin.permissionCreate', 'admin.permissionEdit', 'admin.admins.*'))
                    <li class="nav-item {{ $usersOpen ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ $usersOpen ? 'active' : '' }}" role="button" aria-expanded="{{ $usersOpen ? 'true' : 'false' }}">
                            <i class="nav-icon bi bi-shield-lock"></i>
                            <p>{{ __('admin::layout.nav.users_permissions') }} <i class="nav-arrow bi bi-chevron-right"></i></p>
                        </a>
                        <ul class="nav nav-treeview">
                            @if (Route::has('admin.roleIndex'))
                                <li class="nav-item">
                                    <a href="{{ route('admin.roleIndex') }}" class="nav-link {{ $isActive('admin.roleIndex', 'admin.roleCreate', 'admin.roleEdit', 'admin.roleWithPermission') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-person-badge"></i>
                                        <p>{{ __('admin::layout.nav.roles') }}</p>
                                    </a>
                                </li>
                            @endif
                            @if (Route::has('admin.permissionIndex'))
                                <li class="nav-item">
                                    <a href="{{ route('admin.permissionIndex') }}" class="nav-link {{ $isActive('admin.permissionIndex', 'admin.permissionCreate', 'admin.permissionEdit') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-key"></i>
                                        <p>{{ __('admin::layout.nav.permissions') }}</p>
                                    </a>
                                </li>
                            @endif
                            @if (Route::has('admin.admins.index'))
                                <li class="nav-item">
                                    <a href="{{ route('admin.admins.index') }}" class="nav-link {{ $isActive('admin.admins.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-person-gear"></i>
                                        <p>{{ __('admin::layout.nav.admins') }}</p>
                                    </a>
                                </li>
                            @endif
                        </ul>
                    </li>
                @endif
            </ul>
        </nav>
    </div>
</aside>
