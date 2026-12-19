{{-- A report stat card with a "How is this calculated" popover. --}}
@php($numeric = $value instanceof \App\Support\Money || (is_string($value) && preg_match('/^-?\d+\.\d{2}$/', $value)))
<div class="card report-card shadow-sm h-100" style="border-radius:14px" data-metric="{{ $key ?? '' }}">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start">
            <span class="text-body-secondary small">{{ $title }}</span>
            @if (! empty($definition))
                <button type="button" class="btn btn-link p-0 report-info" tabindex="0"
                        data-bs-toggle="popover" data-bs-placement="top" data-bs-title="{{ __('report::reports.how_calculated') }}"
                        data-bs-content="{{ $definition }}" aria-label="{{ __('report::reports.how_title_calculated', ['title' => $title]) }}">
                    <i class="bi bi-info-circle"></i>
                </button>
            @endif
        </div>
        <div class="fs-4 fw-semibold lh-sm mt-1 @if ($numeric && str_starts_with((string) $value, '-')) text-danger @endif">
            {{ $numeric ? money($value) : $value }}
        </div>
        @if (! empty($hint))<div class="small text-body-secondary mt-1">{{ $hint }}</div>@endif
    </div>
</div>
