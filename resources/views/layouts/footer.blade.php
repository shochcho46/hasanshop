<footer class="app-footer d-flex flex-wrap justify-content-between gap-2">
    <span>{{ __('admin::layout.copyright', ['year' => bn_digits(now()->year), 'store' => function_exists('setting') ? setting('general.store_name', config('app.name')) : config('app.name')]) }}</span>
    @if (Route::has('home'))
        <a href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> {{ __('admin::layout.view_store') }}</a>
    @endif
</footer>
