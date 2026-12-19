{{-- Phase 10: the storefront module provides the branded page; this markup is the fallback when it is disabled. --}}
@if (view()->exists('storefront::maintenance'))
@include('storefront::maintenance')
@else
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @include('layouts.favicon')
    <title>{{ __('setting::settings.maintenance.title', ['store' => $storeName]) }}</title>
    <style>
        :root { --ink: #0E0B16; --paper: #FBF8F3; --mute: #6B6577;
                --aurora: linear-gradient(120deg, #FF8A1F, #E6357A 45%, #6C3CE9 80%, #12B5A6); }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem;
               background: var(--paper); color: var(--ink);
               font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        main { max-width: 34rem; text-align: center; }
        .bar { height: 6px; width: 120px; margin: 0 auto 2rem; border-radius: 999px; background: var(--aurora); }
        h1 { font-size: clamp(1.8rem, 5vw, 2.8rem); letter-spacing: -0.02em; margin: 0 0 1rem; }
        p { color: var(--mute); line-height: 1.6; margin: 0 0 .75rem; }
        a { color: var(--ink); }
    </style>
</head>
<body>
    <main>
        <div class="bar" aria-hidden="true"></div>
        <h1>{{ __('setting::settings.maintenance.heading', ['store' => $storeName]) }}</h1>
        <p>{{ $message }}</p>
        @if ($phone)
            <p>{{ __('setting::settings.maintenance.call') }} <a href="tel:{{ $phone }}">{{ $phone }}</a>.</p>
        @endif
    </main>
</body>
</html>
@endif
