{{-- Admin sign-in (phase 11): branded, centred card with the store logo from settings. --}}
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
    <title>{{ __('admin::auth.sign_in_title') }} · {{ __('admin::auth.title_suffix', ['store' => $storeName]) }}</title>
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
                    <div class="auth-sub">{{ __('admin::auth.sign_in_subtitle') }}</div>
                </div>
            </div>

            @if (session('message'))
                <div class="alert alert-{{ $flashType }} py-2 small" role="{{ $flashType === 'danger' ? 'alert' : 'status' }}">{{ session('message') }}</div>
            @endif

            <form action="{{ route('adminValidateLogin') }}" method="post" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email_or_phone" class="form-label">{{ __('admin::auth.email_or_mobile') }}</label>
                    <div class="input-group @error('email_or_phone') has-validation @enderror">
                        <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                        <input id="email_or_phone" type="text" name="email_or_phone" value="{{ old('email_or_phone') }}"
                               class="form-control @error('email_or_phone') is-invalid @enderror" autocomplete="username" autofocus required
                               placeholder="{{ __('admin::auth.email_or_mobile_placeholder') }}">
                        @error('email_or_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <label for="password" class="form-label">{{ __('admin::auth.password') }}</label>
                        <a href="{{ route('loadForgetMyPass') }}" class="small">{{ __('admin::auth.forgot_link') }}</a>
                    </div>
                    <div class="input-group @error('password') has-validation @enderror">
                        <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                               autocomplete="current-password" required placeholder="{{ __('admin::auth.password_placeholder') }}">
                        <button type="button" class="input-group-text password-toggle" data-password-toggle aria-label="{{ __('admin::auth.show_password') }}" aria-controls="password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember" @checked(old('remember'))>
                    <label class="form-check-label small" for="remember">{{ __('admin::auth.remember') }}</label>
                </div>

                <button type="submit" class="btn btn-primary w-100" data-submit>
                    <span data-label>{{ __('admin::auth.sign_in') }}</span>
                </button>
            </form>
        </div>
        <p class="auth-footer">{{ __('admin::auth.staff_only', ['year' => bn_digits(now()->year), 'store' => $storeName]) }}</p>
    </div>
</main>
<script>
    (function () {
        var i18n = {!! json_encode(['show' => __('admin::auth.show_password'), 'hide' => __('admin::auth.hide_password'), 'signingIn' => __('admin::auth.signing_in')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
        var toggle = document.querySelector('[data-password-toggle]');
        var input = document.getElementById('password');
        if (toggle && input) {
            toggle.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                toggle.setAttribute('aria-label', show ? i18n.hide : i18n.show);
                toggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        }
        var form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function () {
                var button = form.querySelector('[data-submit]');
                button.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>' + i18n.signingIn + '</span>';
                setTimeout(function () { button.disabled = true; }, 0);
            });
        }
    })();
</script>
</body>
</html>
