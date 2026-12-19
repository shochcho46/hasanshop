@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'help' => null,
    'required' => false,
    'prefix' => null,
    'suffix' => null,
    'options' => [],
    'placeholder' => null,
    'rows' => 4,
])

@php
    $id = $attributes->get('id', 'field_'.str_replace(['[', ']', '.'], '_', $name));
    $dotName = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $current = old($dotName, $value);
    $hasError = $errors->has($dotName);
    $inputAttributes = $attributes->except('id')->class(['is-invalid' => $hasError]);
@endphp

<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label fw-medium">
            {{ $label }} @if ($required)<span class="text-danger" aria-hidden="true">*</span>@endif
        </label>
    @endif

    @if ($prefix || $suffix)<div class="input-group @if ($hasError) has-validation @endif">@endif
        @if ($prefix)<span class="input-group-text">{{ $prefix }}</span>@endif

        @if ($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
                @required($required) {{ $inputAttributes->merge(['class' => 'form-control']) }}>{{ $current }}</textarea>
        @elseif ($type === 'select')
            <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $inputAttributes->merge(['class' => 'form-select']) }}>
                @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
                @foreach ($options as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
            </select>
        @else
            <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" placeholder="{{ $placeholder }}"
                @required($required) {{ $inputAttributes->merge(['class' => 'form-control']) }}>
        @endif

        @if ($suffix)<span class="input-group-text">{{ $suffix }}</span>@endif
        @if ($hasError)<div class="invalid-feedback">{{ $errors->first($dotName) }}</div>@endif
    @if ($prefix || $suffix)</div>@endif

    @if ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
