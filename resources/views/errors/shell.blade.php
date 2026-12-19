{{-- Shared standalone error layout (403, 419, 429, 503, 4xx): no database, no Vite, no debug details.
     Strings come from admin::errors.*; the locale is resolved in bootstrap/app.php for every error. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title')</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: #0E0B16; color: #FBF8F3; font-family: Inter, "Hind Siliguri", "Noto Sans Bengali", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; overflow: hidden; }
        .orb { position: fixed; inset: -25%; background: radial-gradient(40% 40% at 30% 30%, rgba(255,138,31,.5), transparent 70%), radial-gradient(35% 35% at 70% 45%, rgba(230,53,122,.45), transparent 70%), radial-gradient(40% 40% at 50% 85%, rgba(108,60,233,.4), transparent 70%); filter: blur(30px); }
        main { position: relative; max-width: 34rem; text-align: center; }
        .code { font-family: "Space Grotesk", Inter, sans-serif; font-weight: 700; font-size: clamp(4rem, 18vw, 9rem); line-height: .9; margin: 0; letter-spacing: -0.04em; background: linear-gradient(120deg, #FF8A1F, #E6357A 45%, #6C3CE9 80%, #12B5A6); -webkit-background-clip: text; background-clip: text; color: transparent; }
        h1 { font-size: clamp(1.5rem, 5vw, 2.2rem); letter-spacing: -0.02em; margin: .5rem 0 1rem; }
        html[lang="bn"] h1 { letter-spacing: 0; line-height: 1.4; }
        p { color: rgba(251,248,243,.78); line-height: 1.6; }
        html[lang="bn"] p { line-height: 1.7; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; justify-content: center; margin-top: 1rem; }
        .btn { display: inline-block; padding: .9rem 1.4rem; border-radius: 999px; background: #FBF8F3; color: #0E0B16; font-weight: 700; text-decoration: none; }
        .btn--ghost { background: transparent; color: #FBF8F3; border: 1px solid rgba(251,248,243,.4); }
        .btn:focus-visible { outline: 3px solid #12B5A6; outline-offset: 3px; }
    </style>
</head>
<body>
    <div class="orb" aria-hidden="true"></div>
    <main>
        <p class="code" aria-hidden="true">@yield('code')</p>
        <h1>@yield('heading')</h1>
        <p>@yield('text')</p>
        <div class="actions">
            @hasSection('actions')
                @yield('actions')
            @else
                @if (request()->is('admin', 'admin/*') && Route::has('admin.dashboard'))
                    <a class="btn" href="{{ route('admin.dashboard') }}">{{ __('admin::errors.back_to_dashboard') }}</a>
                @else
                    <a class="btn" href="{{ url('/') }}">{{ __('admin::errors.back_home') }}</a>
                @endif
            @endif
        </div>
    </main>
</body>
</html>
