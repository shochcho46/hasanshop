@extends('storefront::layouts.shop')

@section('page', 'home')
@section('body_class', 'is-home')
@section('main_class', 'home')

@push('meta')
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $shop['name'] }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit($hero['subtitle'], 150) }}">
    <meta property="og:url" content="{{ route('home') }}">
    @if ($hero['image'])<meta property="og:image" content="{{ $hero['image'] }}">@endif
@endpush

@section('content')
    {{-- 1. Hero: aurora mesh + 3–4 depth layers + split headline. data-motion="rich" loads GSAP. --}}
    <section class="hero" data-motion="rich" aria-labelledby="hero-title">
        <div class="hero__layer hero__aurora" data-parallax="depth" data-depth="0.15" aria-hidden="true">
            <div class="aurora"><span></span><span></span><span></span><span></span></div>
        </div>
        <div class="hero__grain" aria-hidden="true"></div>

        <div class="hero__floats" aria-hidden="true">
            @if ($hero['image'])
                <figure class="float float--0 float--hero" data-parallax="depth" data-depth="0.35">
                    <img src="{{ $hero['image'] }}" alt="" width="720" height="720" fetchpriority="high" decoding="async">
                </figure>
            @endif
            @foreach ($hero['products'] as $product)
                @php($img = \Modules\Storefront\Support\ProductMedia::main($product, 'card'))
                <figure class="float float--{{ $loop->index + ($hero['image'] ? 1 : 0) }}" data-parallax="depth" data-depth="{{ [0.55, 0.3, 0.75, 0.45][$loop->index] ?? 0.4 }}">
                    <img src="{{ $img['src'] }}" @if ($img['srcset']) srcset="{{ $img['srcset'] }}" sizes="(min-width: 1024px) 22vw, 40vw" @endif alt="" width="800" height="800" decoding="async"
                         @if ($loop->first && ! $hero['image']) fetchpriority="high" @else fetchpriority="low" @endif>
                </figure>
            @endforeach
        </div>

        <div class="hero__content wrap">
            <p class="hero__kicker"><span class="dot-live" aria-hidden="true"></span> {{ $shop['name'] }} · {{ $trust['cod'] ? __('storefront::shop.kicker_cod') : __('storefront::shop.kicker_fast') }}</p>
            <h1 class="hero__title" id="hero-title" data-split>{{ $hero['title'] }}</h1>
            <p class="hero__sub">{{ $hero['subtitle'] }}</p>
            <div class="hero__cta">
                <a class="btn btn--primary btn--lg" href="{{ route('shop.index') }}" data-magnetic>{{ __('storefront::shop.start_shopping') }} <x-storefront::icon name="arrow-right" :size="18" /></a>
                <a class="btn btn--glass btn--lg" href="{{ route('shop.track.lookup') }}">{{ __('storefront::shop.track_an_order') }}</a>
            </div>
        </div>
        <a class="hero__scroll" href="#home-after-hero" aria-label="{{ __('storefront::shop.scroll_to_products') }}"><span></span></a>
    </section>

    {{-- 2. Scroll-velocity marquee: categories + announcement. --}}
    @if ($categories->isNotEmpty() || $shop['announcement'])
        <div class="marquee" id="home-after-hero" aria-hidden="true">
            <div class="marquee__track" data-marquee data-velocity>
                @for ($i = 0; $i < 2; $i++)
                    @if ($shop['announcement'])<span class="marquee__item marquee__item--accent">{{ $shop['announcement'] }}</span>@endif
                    @foreach ($categories as $category)
                        <span class="marquee__item">{{ $category->tr('name') }}</span>
                    @endforeach
                @endfor
            </div>
        </div>
    @endif

    {{-- 3. Categories: pinned horizontal rail on desktop, snap carousel on mobile. --}}
    @if ($categories->isNotEmpty())
        <section class="rail" data-pin-rail aria-labelledby="cats-title">
            <div class="wrap">
                <x-storefront::section-heading :eyebrow="__('storefront::shop.browse')" :title="__('storefront::shop.shop_by_category')" id="cats-title" :href="route('shop.index')" :link-label="__('storefront::shop.all_products')" />
            </div>
            <div class="rail__viewport">
                <div class="rail__track" data-rail-track>
                    @foreach ($categories as $category)
                        <x-storefront::category-tile :category="$category" :index="$loop->index" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 4a. Featured: bento grid, large first tile. --}}
    @if ($featured->isNotEmpty())
        <section class="section wrap" aria-labelledby="featured-title" data-wipe>
            <x-storefront::section-heading :eyebrow="__('storefront::shop.hand_picked')" :title="__('storefront::shop.featured')" id="featured-title" :href="route('shop.index')" />
            <div class="bento" data-stagger>
                @foreach ($featured as $product)
                    <x-storefront::product-card :product="$product" :variant="$loop->first ? 'feature' : null" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4b. Hot deals: gradient border glow + live discount pill. --}}
    @if ($deals->isNotEmpty())
        <section class="section section--dark" aria-labelledby="deals-title" data-wipe>
            <div class="wrap">
                <x-storefront::section-heading :eyebrow="__('storefront::shop.prices_dropped')" :title="__('storefront::shop.hot_deals')" id="deals-title" :href="route('shop.index', ['sort' => 'price_asc'])" />
                <p class="deals__live"><span class="dot-live" aria-hidden="true"></span> {{ __('storefront::shop.live_discounts') }}</p>
                <div class="grid grid--4" data-stagger>
                    @foreach ($deals as $product)
                        <x-storefront::product-card :product="$product" variant="deal" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 4c. Best sellers: numbered ranking cards. --}}
    @if ($bestSellers->isNotEmpty())
        <section class="section wrap" aria-labelledby="best-title" data-wipe>
            <x-storefront::section-heading :eyebrow="__('storefront::shop.loved_by_customers')" :title="__('storefront::shop.best_sellers')" id="best-title" :href="route('shop.index', ['sort' => 'popular'])" />
            <div class="grid grid--4" data-stagger>
                @foreach ($bestSellers as $product)
                    <x-storefront::product-card :product="$product" variant="rank" :rank="$loop->iteration" />
                @endforeach
            </div>
        </section>
    @endif

    {{-- 4d. New arrivals. --}}
    @if ($latest->isNotEmpty())
        <section class="section wrap" aria-labelledby="new-title" data-wipe>
            <x-storefront::section-heading :eyebrow="__('storefront::shop.just_landed')" :title="__('storefront::shop.new_arrivals')" id="new-title" :href="route('shop.index', ['sort' => 'latest'])" />
            <div class="grid grid--4" data-stagger>
                @foreach ($latest as $product)
                    <x-storefront::product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endif

    @if ($featured->isEmpty() && $latest->isEmpty())
        <section class="section wrap">
            <x-storefront::empty-state :title="__('storefront::shop.empty_home_title')" icon="sparkle">
                <p>{{ __('storefront::shop.empty_home_body') }}</p>
                @if ($shop['phone'])<p>{!! __('storefront::shop.empty_home_call', ['phone' => '<a href="tel:'.e(preg_replace('/[^0-9+]/', '', $shop['phone'])).'">'.e($shop['phone']).'</a>']) !!}</p>@endif
            </x-storefront::empty-state>
        </section>
    @endif

    {{-- 5. Trust strip (from settings flags). --}}
    <section class="trust wrap" aria-label="{{ __('storefront::shop.why_us') }}">
        <ul class="trust__list" data-stagger>
            @if ($trust['cod'])
                <li class="trust__item"><span class="trust__icon"><x-storefront::icon name="cash" :size="26" /></span><div><h3>{{ __('storefront::shop.trust_cod_title') }}</h3><p>{{ __('storefront::shop.trust_cod_body') }}</p></div></li>
            @endif
            <li class="trust__item"><span class="trust__icon"><x-storefront::icon name="truck" :size="26" /></span><div><h3>{{ __('storefront::shop.trust_fast_title') }}</h3><p>{{ $trust['freeThreshold'] ? __('storefront::shop.trust_free_over', ['amount' => money($trust['freeThreshold'])]) : __('storefront::shop.trust_nationwide') }}</p></div></li>
            @if ($trust['returns'])
                <li class="trust__item"><span class="trust__icon"><x-storefront::icon name="return" :size="26" /></span><div><h3>{{ __('storefront::shop.trust_returns_title') }}</h3><p><a href="{{ route('shop.page', 'return-policy') }}">{{ __('storefront::shop.trust_returns_link') }}</a></p></div></li>
            @endif
            <li class="trust__item"><span class="trust__icon"><x-storefront::icon name="shield" :size="26" /></span><div><h3>{{ __('storefront::shop.trust_no_account_title') }}</h3><p>{{ __('storefront::shop.trust_no_account_body') }}</p></div></li>
        </ul>
    </section>

    {{-- 6. Footer CTA. --}}
    <section class="cta wrap" aria-labelledby="cta-title" data-wipe>
        <div class="cta__panel">
            <div class="aurora aurora--panel" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
            <h2 class="cta__title" id="cta-title" data-split>{{ __('storefront::shop.cta_title') }}</h2>
            <p class="cta__sub">{{ __('storefront::shop.cta_sub') }}</p>
            <div class="hero__cta">
                <a class="btn btn--light btn--lg" href="{{ route('shop.index') }}" data-magnetic>{{ __('storefront::shop.shop_now') }} <x-storefront::icon name="arrow-right" :size="18" /></a>
                @if ($trust['phone'])<a class="btn btn--glass btn--lg" href="tel:{{ preg_replace('/[^0-9+]/', '', $trust['phone']) }}"><x-storefront::icon name="phone" :size="18" /> {{ $trust['phone'] }}</a>@endif
            </div>
        </div>
    </section>
@endsection
