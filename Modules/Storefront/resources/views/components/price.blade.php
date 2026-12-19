{{--
    Price block from PricingService (backend-computed discount): selling price, struck-through regular price
    and a −X% pill. Pass :product, or :regular and :selling for raw values. The large size carries data-count
    hooks so the product page can count the price (down from the regular price when discounted).
--}}
@props(['product' => null, 'regular' => null, 'selling' => null, 'size' => 'md', 'savings' => false])
@php
    $pricing = app(\Modules\Product\Services\PricingService::class);
    $b = $product ? $pricing->priceBreakdown($product) : $pricing->breakdown($regular, $selling);
@endphp
<div {{ $attributes->class(['price', 'price--'.$size]) }}>
    <span class="price__now"><span class="sr-only">{{ __('storefront::shop.sr_price') }} </span><span class="price__amt" @if ($size === 'lg') data-count="{{ $b['selling'] }}" data-count-from="{{ $b['has_discount'] ? $b['regular'] : '0' }}" data-count-manual @endif>{{ money($b['selling']) }}</span></span>
    @if ($b['has_discount'])
        <s class="price__was"><span class="sr-only">{{ __('storefront::shop.sr_regular_price') }} </span>{{ money($b['regular']) }}</s>
        <span class="pill pill--deal"><span aria-hidden="true">−{{ localized_number($b['discount_percentage']) }}%</span><span class="sr-only">{{ __('storefront::shop.percent_off', ['percent' => localized_number($b['discount_percentage'])]) }}</span></span>
    @endif
    @if ($savings && $b['has_discount'])
        <p class="price__save">{{ __('storefront::shop.you_save_amount', ['amount' => money($b['discount_amount']), 'percent' => localized_number($b['discount_percentage'])]) }}</p>
    @endif
</div>
