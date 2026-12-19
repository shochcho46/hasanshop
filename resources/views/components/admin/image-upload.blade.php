@props([
    'name',
    'label' => __('admin::components.image'),
    'current' => null,          {{-- URL of the saved image (single mode) --}}
    'multiple' => false,
    'accept' => '.jpg,.jpeg,.png,.webp',
    'help' => null,
    'removeName' => null,       {{-- checkbox name to remove the saved image (single mode) --}}
])

@php
    $id = 'upload_'.str_replace(['[', ']'], '', $name);
    $dotName = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $error = $errors->first($dotName) ?: $errors->first($dotName.'.*');
@endphp

<div class="mb-3 admin-image-upload" data-upload>
    <label class="form-label fw-medium" for="{{ $id }}">{{ $label }}</label>

    <label for="{{ $id }}" class="d-block border border-2 rounded-3 p-3 text-center text-body-secondary {{ $error ? 'border-danger' : '' }}"
           style="border-style:dashed !important;cursor:pointer" data-dropzone>
        <div data-preview class="d-flex flex-wrap gap-2 justify-content-center mb-2">
            @if ($current && ! $multiple)
                <img src="{{ $current }}" alt="{{ __('admin::components.current_image') }}" class="rounded-2" style="max-height:140px;max-width:100%;object-fit:contain" data-current>
            @endif
        </div>
        <i class="bi bi-cloud-arrow-up fs-3 d-block" aria-hidden="true"></i>
        <span class="small">{{ $multiple ? __('admin::components.drop_images') : __('admin::components.drop_image') }}</span>
    </label>

    <input type="file" id="{{ $id }}" name="{{ $name }}" accept="{{ $accept }}" class="visually-hidden" @if ($multiple) multiple @endif data-input>

    @if ($removeName && $current)
        <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="{{ $removeName }}" value="1" id="{{ $id }}_remove">
            <label class="form-check-label small" for="{{ $id }}_remove">{{ __('admin::components.remove_image') }}</label>
        </div>
    @endif

    @if ($help)<div class="form-text">{{ $help }}</div>@endif
    @if ($error)<div class="text-danger small mt-1">{{ $error }}</div>@endif
</div>

@once
    @push('custome-js')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-upload]').forEach(function (wrap) {
                    var input = wrap.querySelector('[data-input]');
                    var zone = wrap.querySelector('[data-dropzone]');
                    var preview = wrap.querySelector('[data-preview]');

                    function render(files) {
                        preview.querySelectorAll('[data-new]').forEach(function (el) { el.remove(); });
                        if (files.length && !input.multiple) {
                            var current = preview.querySelector('[data-current]');
                            if (current) current.style.display = 'none';
                        }
                        Array.prototype.forEach.call(files, function (file) {
                            if (!file.type.startsWith('image/')) return;
                            var img = document.createElement('img');
                            img.dataset.new = '1';
                            img.alt = file.name;
                            img.className = 'rounded-2';
                            img.style.cssText = 'max-height:' + (input.multiple ? '80px' : '140px') + ';max-width:100%;object-fit:contain';
                            img.src = URL.createObjectURL(file);
                            preview.appendChild(img);
                        });
                    }

                    input.addEventListener('change', function () { render(input.files); });
                    ['dragenter', 'dragover'].forEach(function (evt) {
                        zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.add('bg-body-tertiary'); });
                    });
                    ['dragleave', 'drop'].forEach(function (evt) {
                        zone.addEventListener(evt, function (e) { e.preventDefault(); zone.classList.remove('bg-body-tertiary'); });
                    });
                    zone.addEventListener('drop', function (e) {
                        if (!e.dataTransfer || !e.dataTransfer.files.length) return;
                        input.files = e.dataTransfer.files;
                        render(input.files);
                    });
                });
            });
        </script>
    @endpush
@endonce
