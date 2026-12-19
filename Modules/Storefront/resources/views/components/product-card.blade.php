{{--
    Product card: image (srcset from conversions), category, name, price block, stock state, quick add.
    Quick add is a normal form POST to the cart (works without JS); cart.js upgrades it to fetch + fly-to-cart.
    Variants: null | feature (large bento tile) | deal (glowing border) | rank (numbered best seller).
--}}
@props(['product', 'variant' => null, 'rank' => null, 'eager' => false, 'sizes' => '(min-width: 1200px) 280px, (min-width: 768px) 33vw, 50vw'])
@php
    $image = \Modules\Storefront\Support\ProductMedia::main($product, $variant === 'feature' ? 'large' : 'card');
    $pricing = app(\Modules\Product\Services\PricingService::class)->priceBreakdown($product);
    $availability = $product->availability();
    $url = route('shop.product', $product->slug);
@endphp
<article {{ $attributes->class(['pcard', 'pcard--'.$variant => $variant, 'is-soldout' => ! $availability->isPurchasable()]) }} data-tilt>
    <a class="pcard__media" href="{{ $url }}" tabindex="-1" aria-hidden="true">
        <img src="{{ $image['src'] }}" @if ($image['srcset']) srcset="{{ $image['srcset'] }}" sizes="{{ $variant === 'feature' ? '(min-width: 1024px) 50vw, 100vw' : $sizes }}" @endif
             alt="" width="800" height="800" decoding="async" @if ($eager) loading="eager" @else loading="lazy" @endif>
        @if ($pricing['has_discount'])
            <span class="pcard__ribbon">−{{ localized_number($pricing['discount_percentage']) }}%</span>
        @endif
        @if ($rank)
            <span class="pcard__rank">{{ bn_digits(str_pad((string) $rank, 2, '0', STR_PAD_LEFT)) }}</span>
        @endif
    </a>
    <div class="pcard__body">
        @if ($product->category)
            <p class="pcard__cat">{{ $product->category->tr('name') }}</p>
        @endif
        <h3 class="pcard__title"><a href="{{ $url }}">{{ $product->tr('name') }}</a></h3>
        <x-storefront::price :product="$product" size="sm" />
        <div class="pcard__foot">
            <x-storefront::stock-badge :availability="$availability" />
            <form class="pcard__add" method="POST" action="{{ route('shop.cart.items.store') }}" data-add-to-cart>
                @csrf
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <input type="hidden" name="quantity" value="1">
                <button type="submit" class="btn-add" data-magnetic @disabled(! $availability->isPurchasable())>
                    <x-storefront::icon name="plus" :size="16" />
                    <span>{{ $availability->isPurchasable() ? __('storefront::shop.add') : __('storefront::shop.sold_out') }}</span>
                    <span class="sr-only"> {{ __('storefront::shop.add_to_cart_sr', ['name' => $product->tr('name')]) }}</span>
                </button>
            </form>
        </div>
    </div>
</article>
