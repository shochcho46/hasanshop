@props(['amount', 'strike' => false])

@if ($strike)
    <del {{ $attributes->merge(['class' => 'text-body-secondary small']) }}>{{ money($amount) }}</del>
@else
    <span {{ $attributes }}>{{ money($amount) }}</span>
@endif
