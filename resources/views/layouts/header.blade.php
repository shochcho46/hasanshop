{{--
    Compact admin top bar (phase 11): sidebar toggle, store brand (logo + name from settings),
    the current page title, a pending-orders chip, "view store" and the account menu.
    $adminBrand / $pendingOrdersCount come from Modules\Admin\View\AdminLayoutComposer.
--}}
@php
    $brand = $adminBrand ?? ['name' => config('app.name'), 'logo_url' => null, 'initials' => 'HS'];
    $pending = (int) ($pendingOrdersCount ?? 0);
    $admin = auth('admin')->user();
    $customer = $admin ? null : auth('web')->user();
    $person = $admin ?? $customer;
    $personName = $person?->name ?? __('admin::layout.account');
    $personInitials = collect(preg_split('/\s+/u', trim((string) $personName)) ?: [])->filter()->take(2)
        ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))->implode('');
    $roleName = $admin && method_exists($admin, 'getRoleNames') ? $admin->getRoleNames()->first() : null;
    $pageTitle = trim($__env->yieldContent('title'));
@endphp
<nav class="app-header navbar navbar-expand" aria-label="{{ __('admin::layout.top_bar') }}">
    <div class="container-fluid gap-2">
        <ul class="navbar-nav align-items-center">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="{{ __('admin::layout.toggle_navigation') }}">
                    <i class="bi bi-list fs-5" aria-hidden="true"></i>
                </a>
            </li>
            <li class="nav-item d-lg-none">
                <a href="{{ $admin && Route::has('admin.dashboard') ? route('admin.dashboard') : (Route::has('home') ? route('home') : '#') }}" class="header-brand nav-link px-1">
                    @if ($brand['logo_url'])
                        <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['name'] }}" height="28">
                    @else
                        <span class="text-truncate" style="max-width: 46vw">{{ $brand['name'] }}</span>
                    @endif
                </a>
            </li>
            @if ($pageTitle !== '')
                <li class="nav-item d-none d-lg-block">
                    <span class="header-title px-2">{{ $pageTitle }}</span>
                </li>
            @endif
        </ul>

        <ul class="navbar-nav ms-auto align-items-center gap-1">
            @if ($admin && $pending > 0 && $admin->can('orders.view') && Route::has('admin.orders.index'))
                <li class="nav-item">
                    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="header-chip" title="{{ __('admin::layout.pending_chip_title') }}">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        <span>{{ localized_number($pending) }}<span class="d-none d-sm-inline"> {{ __('admin::layout.pending') }}</span></span>
                    </a>
                </li>
            @endif

            @if (Route::has('home'))
                <li class="nav-item d-none d-md-block">
                    <a class="nav-link" href="{{ route('home') }}" target="_blank" rel="noopener" title="{{ __('admin::layout.view_store_title') }}">
                        <i class="bi bi-shop" aria-hidden="true"></i> <span class="small fw-semibold">{{ __('admin::layout.view_store') }}</span>
                    </a>
                </li>
            @endif

            <li class="nav-item">
                <x-locale-switcher class="admin-locale-switcher d-none d-md-flex" />
                <x-locale-switcher variant="toggle" class="admin-locale-switcher d-flex d-md-none" />
            </li>

            <li class="nav-item d-none d-sm-block">
                <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="{{ __('admin::layout.toggle_fullscreen') }}">
                    <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                    <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none;"></i>
                </a>
            </li>

            @if ($person)
                <li class="nav-item dropdown user-menu">
                    <a href="#" class="nav-link d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('admin::layout.account_menu') }}">
                        <span class="avatar" aria-hidden="true">{{ $personInitials ?: 'A' }}</span>
                        <span class="d-none d-md-inline text-start lh-sm">
                            <span class="d-block fw-semibold small text-body">{{ $personName }}</span>
                            @if ($roleName)
                                <span class="d-block text-body-secondary" style="font-size:.7rem">{{ $roleName }}</span>
                            @endif
                        </span>
                        <i class="bi bi-chevron-down small text-body-secondary d-none d-md-inline" aria-hidden="true"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="px-2 pt-1 pb-2">
                            <div class="fw-semibold text-body">{{ $personName }}</div>
                            <div class="small text-body-secondary text-truncate">{{ $person->email ?? $person->phone }}</div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        @if ($admin)
                            @if (Route::has('home'))
                                <li><a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-shop"></i> {{ __('admin::layout.view_store') }}</a></li>
                            @endif
                            @if ($admin->can('settings.view') && Route::has('admin.settings.edit'))
                                <li><a class="dropdown-item" href="{{ route('admin.settings.edit', 'general') }}"><i class="bi bi-gear"></i> {{ __('admin::layout.store_settings') }}</a></li>
                            @endif
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="{{ route('admin.logout') }}"><i class="bi bi-box-arrow-right"></i> {{ __('admin::layout.sign_out') }}</a></li>
                        @else
                            @if (Route::has('account.dashboard'))
                                <li><a class="dropdown-item" href="{{ route('account.dashboard') }}"><i class="bi bi-person"></i> {{ __('admin::layout.my_account') }}</a></li>
                            @endif
                            <li><a class="dropdown-item text-danger" href="{{ route('user.logout') }}"><i class="bi bi-box-arrow-right"></i> {{ __('admin::layout.sign_out') }}</a></li>
                        @endif
                    </ul>
                </li>
            @endif
        </ul>
    </div>
</nav>
