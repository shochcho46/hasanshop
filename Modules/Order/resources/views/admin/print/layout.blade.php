<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    @include('layouts.favicon')
    <title>@yield('title') · {{ $store['name'] ?? config('app.name') }}</title>
    @if (app()->getLocale() === 'bn')
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap">
    @endif
    <style>
        @page { size: A4; margin: 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Inter, "Segoe UI", Roboto, Arial, sans-serif; color: #111827; margin: 0; background: #f3f4f6; font-size: 13px; line-height: 1.45; }
        .sheet { background: #fff; width: 210mm; min-height: 297mm; margin: 16px auto; padding: 14mm; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .toolbar { width: 210mm; margin: 16px auto 0; display: flex; gap: 8px; justify-content: flex-end; }
        .toolbar button, .toolbar a { font: inherit; padding: 8px 16px; border-radius: 8px; border: 1px solid #4F46E5; background: #4F46E5; color: #fff; cursor: pointer; text-decoration: none; }
        .toolbar a { background: #fff; color: #4F46E5; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 16px; }
        .brand img { max-height: 56px; max-width: 200px; display: block; margin-bottom: 6px; }
        .brand .name { font-size: 20px; font-weight: 700; }
        .muted { color: #6b7280; }
        .doc-title { text-align: right; }
        .doc-title h1 { margin: 0 0 4px; font-size: 22px; letter-spacing: .04em; text-transform: uppercase; }
        .grid { display: flex; gap: 24px; margin-bottom: 16px; }
        .grid > div { flex: 1; }
        h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #6b7280; margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 6px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
        th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; border-bottom: 1px solid #111827; }
        .r { text-align: right; } .c { text-align: center; }
        .totals { width: 280px; margin-left: auto; margin-top: 12px; }
        .totals td { border: 0; padding: 4px 6px; }
        .totals .grand td { border-top: 2px solid #111827; font-weight: 700; font-size: 15px; padding-top: 8px; }
        html[lang="bn"] body { font-family: Inter, "Hind Siliguri", "Noto Sans Bengali", "Segoe UI", Arial, sans-serif; line-height: 1.6; }
        html[lang="bn"] h1, html[lang="bn"] h2, html[lang="bn"] th, html[lang="bn"] .badge { text-transform: none; letter-spacing: 0; }
        .badge { display: inline-block; padding: 2px 10px; border-radius: 999px; border: 1px solid #111827; font-size: 11px; font-weight: 600; text-transform: uppercase; }
        .foot { margin-top: 28px; padding-top: 10px; border-top: 1px dashed #d1d5db; font-size: 11px; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { margin: 0; width: auto; min-height: auto; padding: 0; box-shadow: none; }
        }
        @yield('styles')
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="{{ route('admin.orders.show', $order) }}">{{ __('order::admin.back_to_order') }}</a>
        <button type="button" onclick="window.print()">{{ __('order::admin.print') }}</button>
    </div>
    <main class="sheet">
        <header class="head">
            <div class="brand">
                @if (! empty($store['logo_url']))
                    <img src="{{ $store['logo_url'] }}" alt="{{ $store['name'] }}">
                @endif
                <div class="name">{{ $store['name'] ?? config('app.name') }}</div>
                @if (! empty($store['address']))<div class="muted">{{ $store['address'] }}</div>@endif
                <div class="muted">
                    @if (! empty($store['phone'])){{ $store['phone'] }}@endif
                    @if (! empty($store['phone']) && ! empty($store['email'])) · @endif
                    @if (! empty($store['email'])){{ $store['email'] }}@endif
                </div>
            </div>
            <div class="doc-title">
                @yield('doc-title')
            </div>
        </header>
        @yield('body')
    </main>
</body>
</html>
