@extends('storefront::layouts.shop')

@php
    // Bangla i18n: display text in the visitor's language (Bangla when filled, else English).
    $pName = $product->tr('name');
    $pShort = $product->tr('short_description');
    $pDescription = $product->tr('description');
    $pCategory = $product->category?->tr('name');
@endphp
@section('title', $pName)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) ($pShort ?: $pDescription ?: $pName)), 155))
@section('page', 'product')
@section('body_class', 'has-buybar')

@php
    $url = route('shop.product', $product->slug);
    $purchasable = $availability->isPurchasable() && $maxQty > 0;
    $schemaAvailability = match ($availability) {
        \Modules\Product\Enums\StockAvailability::OutOfStock => 'https://schema.org/OutOfStock',
        \Modules\Product\Enums\StockAvailability::LowStock => 'https://schema.org/LimitedAvailability',
        default => 'https://schema.org/InStock',
    };
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $pName,
        'sku' => $product->sku,
        'description' => \Illuminate\Support\Str::limit(strip_tags((string) ($pShort ?: $pDescription)), 500) ?: null,
        'image' => array_values(array_unique(array_map(fn ($g) => $g['full'], $gallery))),
        'category' => $pCategory,
        'url' => $url,
        'offers' => [
            '@type' => 'Offer',
            'price' => $price['selling'],
            'priceCurrency' => 'BDT',
            'availability' => $schemaAvailability,
            'url' => $url,
        ],
    ]);
@endphp

@push('meta')
    <link rel="canonical" href="{{ $url }}">
    <meta property="og:type" content="product">
    <meta property="og:title" content="{{ $pName }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) ($pShort ?: $pName)), 150) }}">
    <meta property="og:url" content="{{ $url }}">
    <meta property="og:image" content="{{ $gallery[0]['full'] }}">
    <meta property="product:price:amount" content="{{ $price['selling'] }}">
    <meta property="product:price:currency" content="BDT">
    <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush

@section('content')
    <div class="wrap">
        <x-storefront::breadcrumbs :items="array_filter([
            __('storefront::shop.shop') => route('shop.index'),
            ($pCategory ?? '') => $product->category ? route('shop.category', $product->category->slug) : null,
            $pName => null,
        ], fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH)" />
    </div>

    <section class="pdp wrap" aria-labelledby="pdp-title">
        {{-- Gallery: swipe, thumbs, zoom lightbox (gallery.js). Without JS: first image + thumb links. --}}
        <div class="gallery" data-gallery>
            <div class="gallery__halo" aria-hidden="true"></div>
            <div class="gallery__stage" data-gallery-stage>
                @foreach ($gallery as $image)
                    <figure class="gallery__slide {{ $loop->first ? 'is-active' : '' }}" data-gallery-slide @unless ($loop->first) hidden @endunless>
                        <a href="{{ $image['full'] }}" data-gallery-zoom aria-label="{{ __('storefront::shop.zoom_image', ['n' => localized_number($loop->iteration), 'total' => localized_number(count($gallery))]) }}">
                            <img src="{{ $image['src'] }}" @if ($image['srcset']) srcset="{{ $image['srcset'] }}" sizes="(min-width: 1024px) 50vw, 100vw" @endif
                                 alt="{{ $loop->first ? $pName : __('storefront::shop.image_alt', ['name' => $pName, 'n' => localized_number($loop->iteration)]) }}" width="800" height="800" decoding="async"
                                 @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                        </a>
                    </figure>
                @endforeach
                @if ($price['has_discount'])
                    <span class="gallery__ribbon">−{{ localized_number($price['discount_percentage']) }}%</span>
                @endif
                <span class="gallery__hint" aria-hidden="true"><x-storefront::icon name="zoom" :size="16" /> {{ __('storefront::shop.tap_to_zoom') }}</span>
            </div>
            @if (count($gallery) > 1)
                <div class="gallery__thumbs" role="group" aria-label="{{ __('storefront::shop.product_images') }}">
                    @foreach ($gallery as $image)
                        <a class="gallery__thumb {{ $loop->first ? 'is-active' : '' }}" href="{{ $image['full'] }}" data-gallery-thumb="{{ $loop->index }}" aria-label="{{ __('storefront::shop.show_image', ['n' => localized_number($loop->iteration)]) }}">
                            <img src="{{ $image['thumb'] }}" alt="" width="96" height="96" loading="lazy" decoding="async">
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="pdp__info">
            @if ($product->category)
                <a class="pdp__cat" href="{{ route('shop.category', $product->category->slug) }}">{{ $pCategory }}</a>
            @endif
            <h1 class="pdp__title" id="pdp-title" data-split>{{ $pName }}</h1>

            <x-storefront::price :product="$product" size="lg" :savings="true" />
            <x-storefront::stock-badge :availability="$availability" :left="$stockLeft" />

            @if ($pShort)
                <p class="pdp__short">{{ $pShort }}</p>
            @endif

            <form class="pdp__buy" id="buy-form" method="POST" action="{{ route('shop.cart.items.store') }}" data-add-to-cart>
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                @if ($purchasable)
                    <x-storefront::quantity-stepper id="pdp-qty" :max="$maxQty" />
                    <button type="submit" class="btn btn--primary btn--lg" data-magnetic><x-storefront::icon name="bag" :size="18" /> {{ __('storefront::shop.add_to_cart') }}</button>
                    <button type="submit" class="btn btn--aurora btn--lg" formaction="{{ route('shop.buy-now') }}" data-buy-now data-magnetic>{{ __('storefront::shop.buy_now') }}</button>
                @else
                    <button type="button" class="btn btn--lg" disabled>{{ __('storefront::shop.out_of_stock') }}</button>
                @endif
            </form>

            <ul class="pdp__perks" data-enter="children">
                @if (setting('checkout.cod_enabled', true))<li><x-storefront::icon name="cash" :size="18" /> {{ __('storefront::shop.perk_cod') }}</li>@endif
                <li><x-storefront::icon name="truck" :size="18" /> {{ __('storefront::shop.perk_delivery_fee') }}</li>
                @if (trim((string) setting('pages.returns')) !== '')<li><x-storefront::icon name="return" :size="18" /> <a href="{{ route('shop.page', 'return-policy') }}">{{ __('storefront::shop.perk_returns') }}</a></li>@endif
            </ul>

            <div class="accordion">
                @if (filled($pDescription))
                    <details open>
                        <summary>{{ __('storefront::shop.description') }} <x-storefront::icon name="chevron-down" :size="18" /></summary>
                        <div class="accordion__body prose">{!! nl2br(e($pDescription)) !!}</div>
                    </details>
                @endif
                @if (filled(setting('delivery.instructions')))
                    <details>
                        <summary>{{ __('storefront::shop.delivery') }} <x-storefront::icon name="chevron-down" :size="18" /></summary>
                        <div class="accordion__body prose">{!! nl2br(e(setting('delivery.instructions'))) !!}</div>
                    </details>
                @endif
                @if ($product->sku)
                    <details>
                        <summary>{{ __('storefront::shop.details') }} <x-storefront::icon name="chevron-down" :size="18" /></summary>
                        <div class="accordion__body"><p>{{ __('storefront::shop.sku', ['sku' => $product->sku]) }}</p></div>
                    </details>
                @endif
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="section wrap" aria-labelledby="related-title">
            <x-storefront::section-heading :eyebrow="__('storefront::shop.more_like_this')" :title="__('storefront::shop.you_may_also_like')" id="related-title"
                :href="$product->category ? route('shop.category', $product->category->slug) : route('shop.index')" />
            <div class="scroller" data-drag-rail>
                @foreach ($related as $item)
                    <x-storefront::product-card :product="$item" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- Sticky mobile buy bar: submits the same form (form="buy-form"). --}}
    <div class="buybar" aria-label="{{ __('storefront::shop.buy_label', ['name' => $pName]) }}" role="region" data-buybar>
        <div class="buybar__price">
            <strong>{{ money($price['selling']) }}</strong>
            @if ($price['has_discount'])<s>{{ money($price['regular']) }}</s>@endif
        </div>
        @if ($purchasable)
            <button type="submit" form="buy-form" class="btn btn--primary">{{ __('storefront::shop.add') }}</button>
            <button type="submit" form="buy-form" formaction="{{ route('shop.buy-now') }}" class="btn btn--aurora" data-buy-now>{{ __('storefront::shop.buy_now') }}</button>
        @else
            <button type="button" class="btn" disabled>{{ __('storefront::shop.out_of_stock') }}</button>
        @endif
    </div>
@endsection
