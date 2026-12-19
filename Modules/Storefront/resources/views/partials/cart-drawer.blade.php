{{-- Cart drawer, rendered by cart.js from GET /cart/summary. Without JS the cart buttons are plain links to /cart. --}}
<div class="drawer" id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title" hidden data-drawer>
    <div class="drawer__scrim" data-drawer-close></div>
    <div class="drawer__panel" tabindex="-1">
        <header class="drawer__head">
            <h2 id="cart-drawer-title">{{ __('storefront::shop.your_cart') }}</h2>
            <button type="button" class="iconbtn" data-drawer-close aria-label="{{ __('storefront::shop.close_cart') }}"><x-storefront::icon name="close" /></button>
        </header>
        <div class="drawer__body" data-drawer-lines aria-live="polite">
            <p class="drawer__loading">{{ __('storefront::shop.loading_cart') }}</p>
        </div>
        <footer class="drawer__foot" data-drawer-foot hidden>
            <dl class="sum">
                <div><dt>{{ __('storefront::shop.items') }}</dt><dd data-sum="items_total"></dd></div>
                <div data-sum-row="discount_total"><dt>{{ __('storefront::shop.you_save') }}</dt><dd class="sum__save" data-sum="discount_total"></dd></div>
                <div><dt>{{ __('storefront::shop.delivery') }} <small>{{ __('storefront::shop.estimate') }}</small></dt><dd data-sum="delivery_fee"></dd></div>
                <div class="sum__total"><dt>{{ __('storefront::shop.total') }}</dt><dd data-sum="payable"></dd></div>
            </dl>
            <div class="drawer__cta">
                <a class="btn btn--ghost" href="{{ route('shop.cart.index') }}">{{ __('storefront::shop.view_cart') }}</a>
                @if (Route::has('shop.checkout'))
                    <a class="btn btn--primary" href="{{ route('shop.checkout') }}" data-drawer-checkout>{{ __('storefront::shop.checkout') }} <x-storefront::icon name="arrow-right" :size="18" /></a>
                @endif
            </div>
        </footer>
    </div>
</div>
