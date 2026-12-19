{{-- Number input with −/+ buttons (JS); without JS the plain number input still works. --}}
@props(['name' => 'quantity', 'value' => 1, 'min' => 1, 'max' => 99, 'id' => null, 'label' => null, 'form' => null])
@php($inputId = $id ?? 'qty-'.\Illuminate\Support\Str::random(6))
@php($label = $label ?? __('storefront::shop.quantity'))
<div {{ $attributes->class(['stepper']) }} data-stepper>
    <label class="sr-only" for="{{ $inputId }}">{{ $label }}</label>
    <button type="button" class="stepper__btn" data-step="-1" aria-label="{{ __('storefront::shop.decrease', ['label' => mb_strtolower($label)]) }}" aria-controls="{{ $inputId }}"><x-storefront::icon name="minus" :size="16" /></button>
    <input class="stepper__input" type="number" inputmode="numeric" id="{{ $inputId }}" name="{{ $name }}" value="{{ $value }}" min="{{ $min }}" max="{{ $max }}" step="1" @if ($form) form="{{ $form }}" @endif>
    <button type="button" class="stepper__btn" data-step="1" aria-label="{{ __('storefront::shop.increase', ['label' => mb_strtolower($label)]) }}" aria-controls="{{ $inputId }}"><x-storefront::icon name="plus" :size="16" /></button>
</div>
