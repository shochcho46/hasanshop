@extends('storefront::layouts.shop')

@section('title', $title)
@section('page', 'shop')
@if ($mode === 'search')
    @push('meta')<meta name="robots" content="noindex">@endpush
@endif

@php
    $baseUrl = match ($mode) {
        'category' => route('shop.category', $category->slug),
        'search' => route('shop.search'),
        default => route('shop.index'),
    };
    $keep = array_filter(['sort' => $filters['sort'] !== 'latest' ? $filters['sort'] : null, 'q' => $mode === 'search' ? $filters['q'] : null]);
    $hasFilters = $filters['min_price'] !== null || $filters['max_price'] !== null || $filters['sort'] !== 'latest';
@endphp

@php
    // Category banner art (the category image at depth); falls back to pure aurora layers.
    $bannerImage = $mode === 'category' ? $category->imageUrl('large') : null;
@endphp

@section('content')
    <section class="listing-hero has-backdrop">
        <x-storefront::backdrop :image="$bannerImage" />
        <div class="wrap listing-hero__grid">
            <div class="listing-hero__text">
            <x-storefront::breadcrumbs :items="match ($mode) {
                'category' => [__('storefront::shop.shop') => route('shop.index'), $category->tr('name') => null],
                'search' => [__('storefront::shop.search') => null],
                default => [__('storefront::shop.shop') => null],
            }" />
            <h1 class="listing-hero__title" data-split>{{ $title }}</h1>
            <p class="listing-hero__meta" data-enter>{{ trans_choice('storefront::shop.products_count', $products->total(), ['count' => localized_number($products->total())]) }}</p>

            @if ($mode === 'search')
                <form class="bigsearch" role="search" method="GET" action="{{ route('shop.search') }}" data-search>
                    <label class="sr-only" for="page-search">{{ __('storefront::shop.search_label') }}</label>
                    <x-storefront::icon name="search" :size="22" class="search__icon" />
                    <input id="page-search" class="search__input" type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('storefront::shop.search_big_placeholder') }}"
                           maxlength="100" autocomplete="off" @if (blank($filters['q'])) autofocus @endif
                           role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="page-search-list">
                    <button class="btn btn--primary" type="submit">{{ __('storefront::shop.search') }}</button>
                    <div class="search__panel" id="page-search-list" role="listbox" aria-label="{{ __('storefront::shop.suggestions') }}" hidden></div>
                </form>
            @endif
            </div>
            @if ($bannerImage)
                <figure class="listing-hero__art" aria-hidden="true" data-enter="pop">
                    <img src="{{ $bannerImage }}" alt="" width="460" height="575" decoding="async">
                </figure>
            @endif
        </div>
    </section>

    <div class="filterbar" data-filterbar>
        <div class="wrap filterbar__inner">
            @if ($mode !== 'search' && $categories->isNotEmpty())
                <nav class="chips" aria-label="{{ __('storefront::shop.categories') }}">
                    <a class="chip {{ $category === null ? 'is-active' : '' }}" href="{{ route('shop.index', $keep) }}" @if ($category === null) aria-current="page" @endif>{{ __('storefront::shop.all') }}</a>
                    @foreach ($categories as $cat)
                        <a class="chip {{ $category?->id === $cat->id ? 'is-active' : '' }}" href="{{ route('shop.category', [$cat->slug] + $keep) }}" @if ($category?->id === $cat->id) aria-current="page" @endif>{{ $cat->tr('name') }}</a>
                    @endforeach
                </nav>
            @endif
            <button type="button" class="btn btn--ghost btn--sm filterbar__toggle" data-sheet-open="filter-sheet" aria-controls="filter-sheet" aria-expanded="false">
                <x-storefront::icon name="filter" :size="18" /> {{ __('storefront::shop.filter_sort') }}
            </button>
        </div>

        <form class="sheet" id="filter-sheet" method="GET" action="{{ $baseUrl }}" data-sheet aria-label="{{ __('storefront::shop.filter_and_sort') }}">
            <div class="sheet__head">
                <h2>{{ __('storefront::shop.filter_sort') }}</h2>
                <button type="button" class="iconbtn" data-sheet-close aria-label="{{ __('storefront::shop.close_filters') }}"><x-storefront::icon name="close" /></button>
            </div>
            @if ($mode === 'search')<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
            <div class="sheet__fields wrap">
                <label class="field field--inline">
                    <span class="field__label">{{ __('storefront::shop.sort_by') }}</span>
                    <select name="sort" class="input" data-autosubmit>
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <fieldset class="field field--inline price-range">
                    <legend class="field__label">{{ __('storefront::shop.price_with_symbol', ['symbol' => setting('general.currency_symbol', '৳')]) }}</legend>
                    <label class="sr-only" for="min_price">{{ __('storefront::shop.min_price') }}</label>
                    <input class="input" id="min_price" name="min_price" type="number" inputmode="numeric" min="0" step="1" placeholder="{{ __('storefront::shop.min') }}" value="{{ $filters['min_price'] }}">
                    <span aria-hidden="true">–</span>
                    <label class="sr-only" for="max_price">{{ __('storefront::shop.max_price') }}</label>
                    <input class="input" id="max_price" name="max_price" type="number" inputmode="numeric" min="0" step="1" placeholder="{{ __('storefront::shop.max') }}" value="{{ $filters['max_price'] }}">
                </fieldset>
                <div class="sheet__actions">
                    <button class="btn btn--primary" type="submit">{{ __('storefront::shop.apply') }}</button>
                    @if ($hasFilters)<a class="btn btn--ghost" href="{{ $baseUrl.($mode === 'search' && $filters['q'] ? '?q='.urlencode($filters['q']) : '') }}">{{ __('storefront::shop.clear') }}</a>@endif
                </div>
            </div>
        </form>
    </div>

    <section class="section wrap" aria-label="{{ __('storefront::shop.products') }}">
        @if ($products->isEmpty())
            <x-storefront::empty-state :title="$mode === 'search' && blank($filters['q']) ? __('storefront::shop.empty_search_title') : __('storefront::shop.empty_listing_title')" icon="search">
                @if ($mode === 'search' && blank($filters['q']))
                    <p>{{ __('storefront::shop.empty_search_body') }}</p>
                @else
                    <p>{{ __('storefront::shop.empty_listing_body') }}</p>
                    <p><a class="btn btn--primary" href="{{ route('shop.index') }}">{{ __('storefront::shop.browse_all_products') }}</a></p>
                @endif
            </x-storefront::empty-state>
        @else
            <div class="grid grid--4" data-grid data-stagger>
                @include('storefront::shop.partials.cards', ['products' => $products])
            </div>
            <div class="loadmore">
                @if ($products->hasMorePages())
                    <button type="button" class="btn btn--ghost btn--lg" data-load-more="{{ $products->nextPageUrl() }}" hidden>{{ __('storefront::shop.load_more') }}</button>
                @endif
                <div data-pager>{{ $products->links('storefront::partials.pagination') }}</div>
            </div>
        @endif
    </section>
@endsection
