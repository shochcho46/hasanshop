{{-- Stock state badge. The exact count is shown only when it is passed (low stock on the product page). --}}
@props(['availability', 'left' => null])
@php
    $state = $availability instanceof \Modules\Product\Enums\StockAvailability ? $availability : \Modules\Product\Enums\StockAvailability::from($availability);
    [$tone, $text] = match ($state) {
        \Modules\Product\Enums\StockAvailability::InStock, \Modules\Product\Enums\StockAvailability::Unlimited => ['ok', __('storefront::shop.in_stock')],
        \Modules\Product\Enums\StockAvailability::LowStock => ['low', $left !== null ? __('storefront::shop.only_left', ['count' => localized_number($left)]) : __('storefront::shop.selling_fast')],
        \Modules\Product\Enums\StockAvailability::OutOfStock => ['out', __('storefront::shop.out_of_stock')],
    };
@endphp
<span {{ $attributes->class(['stock', 'stock--'.$tone]) }}><span class="stock__dot" aria-hidden="true"></span>{{ $text }}</span>
