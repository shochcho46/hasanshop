{{--
    Shared shell for the admin password-reset screens (phase 11): forget, otp, confirmpass.
    Same branded, centred card as auth.admin.login. Sections: title, subtitle, content. Stack: auth-js.
--}}
@php
    $storeName = function_exists('setting') ? (string) setting('general.store_name', config('app.name')) : (string) config('app.name');
    $logoUrl = null;
    if (class_exists(\Modules\Setting\Services\SettingService::class)) {
        try { $logoUrl = app(\Modules\Setting\Services\SettingService::class)->fileUrl('general.logo'); } catch (\Throwable) { $logoUrl = null; }
    }
    $initials = collect(preg_split('/\s+/u', trim($storeName)) ?: [])->filter()->take(2)
        ->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))->implode('') ?: 'HS';
    $flashType = match (session('alert-type')) { 'error' => 'danger', 'warning' => 'warning', 'success' => 'success', default => 'info' };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0F1222">
    @include('layouts.favicon')
    <title>@yield('title', __('admin::auth.reset_title')) · {{ __('admin::auth.title_suffix', ['store' => $storeName]) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    @if (app()->getLocale() === 'bn')
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap">
    @endif
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.min.css" integrity="sha256-Qsx5lrStHZyR9REqhUF8iQt73X06c8LGIUPzpOhwRrI=" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-theme.css') }}?v={{ @filemtime(public_path('css/admin-theme.css')) ?: '1' }}">
</head>
<body>
<main class="admin-auth">
    <div class="w-100" style="max-width: 420px">
        <div class="auth-card">
            <div class="auth-locale"><x-locale-switcher /></div>
            <div class="auth-logo">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $storeName }}">
                @else
                    <span class="brand-mark" aria-hidden="true">{{ $initials }}</span>
                @endif
                <div>
                    <div class="store-name">{{ $storeName }}</div>
                    <div class="auth-sub">@yield('subtitle', __('admin::auth.reset_subtitle'))</div>
                </div>
            </div>

            @if (session('message'))
                <div class="alert alert-{{ $flashType }} py-2 small" role="{{ $flashType === 'danger' ? 'alert' : 'status' }}">{{ session('message') }}</div>
            @endif

            @yield('content')

            <p class="text-center small mt-3 mb-0">
                <a href="{{ route('adminLogin') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('admin::auth.back_to_sign_in') }}</a>
            </p>
        </div>
        <p class="auth-footer">{{ __('admin::auth.staff_only', ['year' => bn_digits(now()->year), 'store' => $storeName]) }}</p>
    </div>
</main>
<script>
    (function () {
        var i18n = {!! json_encode(['show' => __('admin::auth.show_password'), 'hide' => __('admin::auth.hide_password'), 'signingIn' => __('admin::auth.signing_in')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
        document.querySelectorAll('[data-password-toggle]').forEach(function (toggle) {
            var input = document.getElementById(toggle.getAttribute('aria-controls'));
            if (!input) { return; }
            toggle.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-label', show ? i18n.hide : i18n.show);
                toggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                var button = event.submitter || form.querySelector('button[type="submit"]');
                if (!button || button.disabled) { return; }
                var label = button.getAttribute('data-loading-text') || button.textContent.trim();
                button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>' + label.replace(/[<>&]/g, '') + '</span>';
                setTimeout(function () { button.disabled = true; }, 0);
            });
        });
    })();
</script>
@stack('auth-js')
</body>
</html>
