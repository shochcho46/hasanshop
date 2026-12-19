{{--
    GET filter form. Put inputs in the slot, each wrapped in a .col-auto / .col-md-* column.
    <x-admin.filter-bar :action="route(...)" :reset-url="route(...)">...</x-admin.filter-bar>
--}}
@props(['action', 'resetUrl' => null, 'submitLabel' => __('admin::components.filter')])

<form method="get" action="{{ $action }}" {{ $attributes->class(['row g-2 align-items-end mb-3 admin-filter-bar']) }} role="search" data-no-loading>
    {{ $slot }}
    <div class="col-12 col-sm-auto d-flex gap-2">
        <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-funnel" aria-hidden="true"></i> {{ $submitLabel }}</button>
        @if ($resetUrl)
            <a href="{{ $resetUrl }}" class="btn btn-outline-secondary flex-fill">{{ __('admin::components.reset') }}</a>
        @endif
    </div>
</form>
