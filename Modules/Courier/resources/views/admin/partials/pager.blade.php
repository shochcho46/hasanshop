{{-- Previous / next for courier lists (the API pages by ?page= and does not send totals). --}}
@php
    $hasRows = $reply !== null && $reply->ok && count($reply->payload()) > 0;
@endphp
@if ($page > 1 || $hasRows)
    <nav class="d-flex align-items-center gap-2 mt-3" aria-label="{{ __('courier::accounts.parcels.page', ['page' => $page]) }}">
        @if ($page > 1)
            <a class="btn btn-sm btn-outline-secondary" href="{{ route($route, array_merge($routeParams ?? [], $query, ['page' => $page - 1])) }}">&larr; {{ __('courier::accounts.parcels.previous') }}</a>
        @endif
        <span class="small text-body-secondary">{{ __('courier::accounts.parcels.page', ['page' => localized_number($page)]) }}</span>
        @if ($hasRows)
            <a class="btn btn-sm btn-outline-secondary" href="{{ route($route, array_merge($routeParams ?? [], $query, ['page' => $page + 1])) }}">{{ __('courier::accounts.parcels.next') }} &rarr;</a>
        @endif
    </nav>
@endif
