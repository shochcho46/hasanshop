{{-- Maintenance page for `storefront.open` (rendered by Modules\Setting's middleware). Standalone: no DB lookups. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="no-js">
<head>
    @include('storefront::partials.head', ['favicon' => $favicon ?? null])
    <meta name="robots" content="noindex">
    <title>{{ $storeName }} · {{ __('storefront::shop.back_soon') }}</title>
    <style>
        body.sf-maint { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #0E0B16; color: #FBF8F3; font-family: Inter, system-ui, sans-serif; overflow: hidden; }
        .sf-maint main { position: relative; z-index: 1; max-width: 36rem; padding: 2rem 1.5rem; text-align: center; }
        html[lang="bn"] body.sf-maint { font-family: Inter, "Hind Siliguri", system-ui, sans-serif; }
        html[lang="bn"] .sf-maint h1 { letter-spacing: 0; line-height: 1.25; }
        .sf-maint h1 { font-family: "Clash Display", "Space Grotesk", Inter, sans-serif; font-size: clamp(2.2rem, 7vw, 4rem); letter-spacing: -0.02em; line-height: 1; margin: 0 0 1rem; }
        .sf-maint p { color: rgba(251, 248, 243, .78); line-height: 1.6; margin: 0 0 .75rem; }
        .sf-maint a { color: #fff; }
        .sf-maint .maint-orb { position: fixed; inset: -20%; background: radial-gradient(40% 40% at 30% 30%, rgba(255,138,31,.55), transparent 70%), radial-gradient(35% 35% at 70% 40%, rgba(230,53,122,.5), transparent 70%), radial-gradient(40% 40% at 50% 80%, rgba(108,60,233,.45), transparent 70%), radial-gradient(30% 30% at 80% 80%, rgba(18,181,166,.4), transparent 70%); filter: blur(30px); animation: maint-drift 18s ease-in-out infinite alternate; }
        @keyframes maint-drift { to { transform: translate3d(4%, -3%, 0) rotate(8deg) scale(1.08); } }
        @media (prefers-reduced-motion: reduce) { .sf-maint .maint-orb { animation: none; } }
    </style>
</head>
<body class="sf-maint">
    <div class="maint-orb" aria-hidden="true"></div>
    <main>
        <p>{{ $storeName }}</p>
        <h1>{{ __('storefront::shop.will_be_back', ['store' => $storeName]) }}</h1>
        <p>{{ $message }}</p>
        @if (! empty($phone))
            <p>{!! __('storefront::shop.need_help_call', ['phone' => '<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $phone)).'">'.e($phone).'</a>']) !!}</p>
        @endif
    </main>
</body>
</html>
