{{-- <x-admin.empty-state title message icon compact>optional actions</x-admin.empty-state> --}}
@props(['title' => __('admin::components.empty_title'), 'message' => null, 'icon' => 'bi bi-inbox', 'compact' => false])

<div {{ $attributes->class(['empty-state', 'compact' => $compact]) }}>
    <span class="empty-icon" aria-hidden="true"><i class="{{ $icon }}"></i></span>
    <div class="empty-title">{{ $title }}</div>
    @if ($message)
        <div class="empty-message">{{ $message }}</div>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-3 d-flex flex-wrap gap-2 justify-content-center">{{ $slot }}</div>
    @endif
</div>
