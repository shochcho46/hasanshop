{{-- @param array<string, ?string> $items label => url (null for the current page) --}}
@props(['items' => []])
<nav {{ $attributes->class(['crumbs']) }} aria-label="{{ __('storefront::shop.breadcrumb') }}">
    <ol>
        <li><a href="{{ route('home') }}">{{ __('storefront::shop.home') }}</a></li>
        @foreach ($items as $label => $url)
            <li>@if ($url && ! $loop->last)<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ $label }}</span>@endif</li>
        @endforeach
    </ol>
</nav>
