{{-- Storefront-styled 404 (phase 10). Falls back to Laravel's minimal error layout if the Storefront module is off. --}}
@extends(view()->exists('storefront::layouts.shop') ? 'storefront::layouts.shop' : 'errors::minimal')

@section('title', __('admin::errors.not_found_title'))
@section('code', '404')
@section('message', __('admin::errors.not_found_title'))
@section('page', 'error')

@section('content')
    <section class="errpage">
        <div class="aurora aurora--soft" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
        <div class="wrap errpage__inner">
            <p class="errpage__code" aria-hidden="true">404</p>
            <h1 class="errpage__title">{{ __('admin::errors.not_found_heading') }}</h1>
            <p class="errpage__text">{{ __('admin::errors.not_found_text') }}</p>
            <div class="hero__cta">
                <a class="btn btn--primary btn--lg" href="{{ route('home') }}">{{ __('admin::errors.back_home') }}</a>
                @if (Route::has('shop.index'))<a class="btn btn--ghost btn--lg" href="{{ route('shop.index') }}">{{ __('admin::errors.browse_products') }}</a>@endif
            </div>
            @if (Route::has('shop.search'))
                <form class="bigsearch bigsearch--center" role="search" method="GET" action="{{ route('shop.search') }}">
                    <label class="sr-only" for="err-search">{{ __('admin::errors.search_products') }}</label>
                    <input id="err-search" class="search__input" type="search" name="q" placeholder="{{ __('admin::errors.search_products') }}" maxlength="100">
                    <button class="btn btn--primary" type="submit">{{ __('admin::errors.search') }}</button>
                </form>
            @endif
        </div>
    </section>
@endsection
