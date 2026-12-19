@props(['eyebrow' => null, 'title', 'href' => null, 'linkLabel' => null, 'id' => null])
<header {{ $attributes->class(['sh']) }}>
    <div>
        @if ($eyebrow)<p class="sh__eyebrow">{{ $eyebrow }}</p>@endif
        <h2 class="sh__title" @if ($id) id="{{ $id }}" @endif data-split>{{ $title }}</h2>
    </div>
    @if ($href)
        <a class="sh__link" href="{{ $href }}">{{ $linkLabel ?? __('storefront::shop.view_all') }} <x-storefront::icon name="arrow-right" :size="18" /></a>
    @endif
</header>
