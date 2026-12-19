@if ($paginator->hasPages())
    <nav class="pager" aria-label="{{ __('storefront::shop.pages') }}">
        @if ($paginator->onFirstPage())
            <span class="pager__btn is-disabled" aria-disabled="true">{{ __('storefront::shop.previous') }}</span>
        @else
            <a class="pager__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('storefront::shop.previous') }}</a>
        @endif
        <span class="pager__info">{{ __('storefront::shop.page_of', ['current' => localized_number($paginator->currentPage()), 'last' => localized_number($paginator->lastPage())]) }}</span>
        @if ($paginator->hasMorePages())
            <a class="pager__btn" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('storefront::shop.next') }}</a>
        @else
            <span class="pager__btn is-disabled" aria-disabled="true">{{ __('storefront::shop.next') }}</span>
        @endif
    </nav>
@endif
