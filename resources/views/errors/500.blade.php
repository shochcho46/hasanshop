{{-- Standalone 500 page (phase 10): no database, no Vite, no debug information. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('admin::errors.server_title') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; background: #0E0B16; color: #FBF8F3; font-family: Inter, "Hind Siliguri", "Noto Sans Bengali", system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; overflow: hidden; }
        .orb { position: fixed; inset: -25%; background: radial-gradient(40% 40% at 30% 30%, rgba(255,138,31,.5), transparent 70%), radial-gradient(35% 35% at 70% 45%, rgba(230,53,122,.45), transparent 70%), radial-gradient(40% 40% at 50% 85%, rgba(108,60,233,.4), transparent 70%); filter: blur(30px); }
        main { position: relative; max-width: 34rem; text-align: center; }
        .code { font-family: "Space Grotesk", Inter, sans-serif; font-weight: 700; font-size: clamp(4rem, 18vw, 9rem); line-height: .9; margin: 0; letter-spacing: -0.04em; background: linear-gradient(120deg, #FF8A1F, #E6357A 45%, #6C3CE9 80%, #12B5A6); -webkit-background-clip: text; background-clip: text; color: transparent; }
        h1 { font-size: clamp(1.5rem, 5vw, 2.2rem); letter-spacing: -0.02em; margin: .5rem 0 1rem; }
        p { color: rgba(251,248,243,.78); line-height: 1.6; }
        a { display: inline-block; margin-top: 1rem; padding: .9rem 1.4rem; border-radius: 999px; background: #FBF8F3; color: #0E0B16; font-weight: 700; text-decoration: none; }
        a:focus-visible { outline: 3px solid #12B5A6; outline-offset: 3px; }
    </style>
</head>
<body>
    <div class="orb" aria-hidden="true"></div>
    <main>
        <p class="code" aria-hidden="true">500</p>
        <h1>{{ __('admin::errors.server_heading') }}</h1>
        <p>{{ __('admin::errors.server_text') }}</p>
        <a href="{{ url('/') }}">{{ __('admin::errors.back_to_shop') }}</a>
    </main>
</body>
</html>
