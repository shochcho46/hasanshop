<footer class="ftr">
    <div class="ftr__glow" aria-hidden="true"></div>
    <div class="wrap ftr__grid">
        <section class="ftr__brand" aria-label="{{ $shop['name'] }}">
            <a class="brand brand--light" href="{{ route('home') }}">
                <span class="brand__mark" aria-hidden="true"></span>
                <span class="brand__name">{{ $shop['name'] }}</span>
            </a>
            <p class="ftr__tag">{{ $shop['cod'] ? __('storefront::shop.footer_tag_cod') : __('storefront::shop.footer_tag') }}</p>
            {{-- Bangla i18n: language toggle (also reachable on mobile, where the header actions are compact). --}}
            <x-locale-switcher class="ftr__lang" />
            <ul class="ftr__contact">
                @if ($shop['phone'])<li><x-storefront::icon name="phone" :size="16" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $shop['phone']) }}">{{ $shop['phone'] }}</a></li>@endif
                @if ($shop['email'])<li><x-storefront::icon name="mail" :size="16" /><a href="mailto:{{ $shop['email'] }}">{{ $shop['email'] }}</a></li>@endif
                @if ($shop['address'])<li><x-storefront::icon name="pin" :size="16" /><span>{{ $shop['address'] }}</span></li>@endif
            </ul>
        </section>

        <nav aria-label="{{ __('storefront::shop.shop') }}">
            <h2 class="ftr__h">{{ __('storefront::shop.shop') }}</h2>
            <ul>
                <li><a href="{{ route('shop.index') }}">{{ __('storefront::shop.all_products') }}</a></li>
                @foreach ($shop['categories']->take(5) as $category)
                    <li><a href="{{ route('shop.category', $category->slug) }}">{{ $category->tr('name') }}</a></li>
                @endforeach
            </ul>
        </nav>

        <nav aria-label="{{ __('storefront::shop.help') }}">
            <h2 class="ftr__h">{{ __('storefront::shop.help') }}</h2>
            <ul>
                <li><a href="{{ route('shop.track.lookup') }}">{{ __('storefront::shop.track_your_order') }}</a></li>
                <li><a href="{{ route('shop.cart.index') }}">{{ __('storefront::shop.your_cart') }}</a></li>
                @if ($shop['user'] && Route::has('account.dashboard'))
                    <li><a href="{{ route('account.dashboard') }}">{{ __('storefront::shop.my_account') }}</a></li>
                @else
                    <li><a href="{{ route('login') }}">{{ __('storefront::shop.log_in') }}</a></li>
                @endif
                @foreach ($shop['pages'] as $slug => $title)
                    <li><a href="{{ route('shop.page', $slug) }}">{{ $title }}</a></li>
                @endforeach
            </ul>
        </nav>

        @if ($shop['social'] !== [])
            <section aria-label="{{ __('storefront::shop.follow_us') }}">
                <h2 class="ftr__h">{{ __('storefront::shop.follow') }}</h2>
                <ul class="ftr__social">
                    @foreach ($shop['social'] as $network => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener" class="iconbtn iconbtn--ghost"><x-storefront::icon :name="$network" :label="ucfirst($network)" /></a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
    <div class="wrap ftr__base">
        <p>{{ __('storefront::shop.copyright', ['year' => bn_digits(now()->year), 'store' => $shop['name']]) }}</p>
        @if ($shop['cod'])<p class="ftr__pay"><x-storefront::icon name="cash" :size="16" /> {{ __('storefront::shop.cod_available') }}</p>@endif
    </div>
</footer>
