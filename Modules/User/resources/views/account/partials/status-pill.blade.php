{{-- @param \BackedEnum|string $status; @param ?string $label --}}
@php
    $pillValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $pillText = $label ?? ($status instanceof \UnitEnum && method_exists($status, 'label') ? $status->label() : \Illuminate\Support\Str::headline($pillValue));
    $known = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled', 'returned', 'paid', 'unpaid', 'partially_paid', 'refunded', 'failed'];
@endphp
<span class="spill spill--{{ in_array($pillValue, $known, true) ? $pillValue : 'default' }}">{{ $pillText }}</span>
