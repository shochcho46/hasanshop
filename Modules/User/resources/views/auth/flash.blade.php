{{-- Flash message (session "message" + "alert-type") rendered server-side; works without JS. --}}
@if (session('message'))
    @php
        $type = match (session('alert-type')) {
            'error' => 'danger',
            'warning' => 'warning',
            'info' => 'info',
            default => 'success',
        };
    @endphp
    <div class="alert alert-{{ $type }} py-2 small" role="{{ $type === 'danger' ? 'alert' : 'status' }}">{{ session('message') }}</div>
@endif
