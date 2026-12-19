{{--
    Storefront CSS/JS through Vite. When neither a build manifest nor a dev server exists (fresh clone,
    CI without `npm run build`), the page still renders as plain HTML instead of throwing.
--}}
@if (is_file(public_path('build/manifest.json')) || is_file(public_path('hot')))
    @vite(['resources/storefront/css/app.css', 'resources/storefront/js/app.js'])
@endif
