{{-- Shared <head> for storefront pages (also used by the standalone maintenance page). --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0E0B16">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if (! empty($favicon))
    <link rel="icon" href="{{ $favicon }}">
@else
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/storefront/mark.svg') }}">
@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">
@if (app()->getLocale() === 'bn')
    {{-- Bangla i18n: a Bangla-capable face after Inter (font stack in tokens.css / html[lang="bn"]). --}}
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&display=swap">
@endif
{{-- no-js → js; `motion-pending` hides the few intro elements until the motion chunk sets them up (CSS failsafe 1.8s). --}}
<script>(function (c) { c.remove('no-js'); c.add('js'); try { if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) c.add('motion-pending'); } catch (e) {} })(document.documentElement.classList);</script>
@include('storefront::partials.assets')
