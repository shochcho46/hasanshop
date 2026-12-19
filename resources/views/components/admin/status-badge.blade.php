{{--
    <x-admin.status-badge :status="$order->status" /> — accepts a backed enum, a string or a bool.
    Colours are keyed by the enum value in admin-theme.css (.status-pending, .status-paid, ...), with a
    tone class (.status-success / -warning / ...) as the fallback for unknown values.
--}}
@props(['status', 'label' => null, 'dot' => true])

@php
    $value = $status instanceof \BackedEnum ? (string) $status->value : (is_bool($status) ? ($status ? 'active' : 'inactive') : (string) $status);
    $text = $label ?? ($status instanceof \UnitEnum && method_exists($status, 'label')
        ? $status->label()
        : (\Illuminate\Support\Facades\Lang::has('admin::components.status.'.$value) ? __('admin::components.status.'.$value) : \Illuminate\Support\Str::headline($value)));
    $variant = match ($value) {
        'active', 'in_stock', 'paid', 'delivered', 'completed', 'verified' => 'success',
        'low_stock', 'pending', 'partially_paid', 'hold', 'booking', 'unpaid', 'in_review' => 'warning',
        'out_of_stock', 'failed', 'returned', 'rejected' => 'danger',
        'shipped', 'featured' => 'primary',
        'confirmed', 'unlimited', 'untracked' => 'info',
        'booked' => 'accent',
        default => 'secondary',
    };
    $key = preg_replace('/[^a-z0-9_-]/', '', strtolower($value));
@endphp

<span {{ $attributes->class(['status-badge', "status-{$variant}", "status-{$key}" => $key !== '', 'no-dot' => ! $dot]) }}>{{ $text }}</span>
