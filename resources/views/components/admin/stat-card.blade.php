{{--
    <x-admin.stat-card title value icon variant href hint info />
    - value: already formatted (use money() for amounts).
    - info: plain-text definition shown in a tooltip next to the title ("how this is calculated").
    - negative: true renders the value in the danger colour (e.g. a net loss).
--}}
@props(['title', 'value', 'icon' => 'bi bi-graph-up', 'variant' => 'primary', 'href' => null, 'hint' => null, 'info' => null, 'negative' => false])

@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['card admin-stat-card h-100 text-decoration-none text-body', 'is-negative' => $negative]) }}>
    <div class="card-body d-flex align-items-center gap-3">
        <span class="stat-icon bg-{{ $variant }}-subtle text-{{ $variant }}" aria-hidden="true">
            <i class="{{ $icon }}"></i>
        </span>
        <div class="min-w-0">
            <div class="stat-label">
                <span class="text-truncate">{{ $title }}</span>
                @if ($info)
                    <span class="stat-info" tabindex="0" role="img" aria-label="{{ $info }}" data-bs-toggle="tooltip" data-bs-placement="top" title="{{ $info }}">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                    </span>
                @endif
            </div>
            <div class="stat-value">{{ $value }}</div>
            @if ($hint)
                <div class="stat-hint">{{ $hint }}</div>
            @endif
        </div>
    </div>
</{{ $tag }}>
