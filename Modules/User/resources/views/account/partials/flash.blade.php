{{-- Inline flash for the account area (the storefront toast is skipped there via the inline_flash section). --}}
@if (session('message'))
    @php
        $type = in_array(session('alert-type'), ['error', 'warning', 'info'], true) ? session('alert-type') : 'success';
        $icon = match ($type) { 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'info', default => 'check' };
    @endphp
    <div class="acc-alert acc-alert--{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}" data-enter>
        <span class="acc-alert__icon" aria-hidden="true"><x-storefront::icon :name="$icon" :size="18" /></span>
        <span>{{ session('message') }}</span>
    </div>
@endif
