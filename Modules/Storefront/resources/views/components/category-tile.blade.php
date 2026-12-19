@props(['category', 'index' => 0])
@php
    $image = $category->imageUrl('thumb');
    $hues = ['saffron', 'magenta', 'violet', 'teal', 'gold'];
@endphp
<a {{ $attributes->class(['ctile', 'ctile--'.$hues[$index % count($hues)]]) }} href="{{ route('shop.category', $category->slug) }}">
    <span class="ctile__art" aria-hidden="true">
        @if ($image)
            <img src="{{ $image }}" alt="" width="400" height="400" loading="lazy" decoding="async">
        @else
            <span class="ctile__mono">{{ mb_strtoupper(mb_substr($category->tr('name'), 0, 1)) }}</span>
        @endif
    </span>
    <span class="ctile__name">{{ $category->tr('name') }}</span>
    @isset($category->products_count)
        <span class="ctile__count">{{ trans_choice('storefront::shop.items_count', $category->products_count, ['count' => localized_number($category->products_count)]) }}</span>
    @endisset
</a>
