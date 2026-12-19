@extends('layouts.app')

@push('custome-css')
<style>
    .settings-nav .nav-link { border-radius: 10px; color: inherit; display: flex; align-items: center; gap: .6rem; padding: .6rem .9rem; }
    .settings-nav .nav-link.active { background: #4F46E5; color: #fff; }
    .settings-card { border-radius: 14px; }
    .settings-file-preview { max-height: 64px; max-width: 160px; object-fit: contain; background: #f3f4f6; border-radius: 8px; padding: 4px; }
</style>
@endpush

@section('content')
@php($groupMeta = $groups[$group])
@php($canEdit = auth('admin')->user()?->can('settings.edit'))

<x-admin.page-header :title="__('setting::settings.title')" :subtitle="$groupMeta['label']" :breadcrumbs="[__('setting::settings.title') => null, $groupMeta['label'] => null]" />

<div class="app-content">
    <div class="container-fluid">
        <div class="row g-4">
            <div class="col-lg-3">
                <div class="card settings-card shadow-sm">
                    <div class="card-body p-2">
                        <nav class="nav flex-column settings-nav" aria-label="{{ __('setting::settings.groups_nav') }}">
                            @foreach ($groups as $key => $meta)
                                <a href="{{ route('admin.settings.edit', $key) }}"
                                   class="nav-link {{ $key === $group ? 'active' : '' }}"
                                   @if ($key === $group) aria-current="page" @endif>
                                    <i class="{{ $meta['icon'] }}"></i> {{ $meta['label'] }}
                                </a>
                            @endforeach
                        </nav>
                    </div>
                </div>
            </div>

            <div class="col-lg-9">
                <div class="card settings-card card-primary card-outline shadow-sm">
                    <div class="card-header">
                        <div class="card-title">{{ __('setting::settings.group_title', ['group' => $groupMeta['label']]) }}</div>
                    </div>

                    <form action="{{ route('admin.settings.update', $group) }}" method="post" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('put')

                        <fieldset @disabled(! $canEdit)>
                            <div class="card-body">
                                @if (! $canEdit)
                                    <div class="alert alert-info">{{ __('setting::settings.read_only') }}</div>
                                @endif

                                @if ($errors->any())
                                    <div class="alert alert-danger">{{ __('setting::settings.fix_errors') }}</div>
                                @endif

                                @foreach ($fields as $key => $field)
                                    @php($inputId = 'setting_'.$key)
                                    @php($current = old($key, $field['value']))

                                    <div class="mb-4">
                                        @switch($field['input'])
                                            @case('switch')
                                                <input type="hidden" name="{{ $key }}" value="0">
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input @error($key) is-invalid @enderror" type="checkbox" role="switch"
                                                           id="{{ $inputId }}" name="{{ $key }}" value="1" @checked((bool) $current)>
                                                    <label class="form-check-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
                                                    @error($key) <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                                </div>
                                                @break

                                            @case('select')
                                                <label class="form-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
                                                <select class="form-select @error($key) is-invalid @enderror" id="{{ $inputId }}" name="{{ $key }}">
                                                    @foreach ($field['options'] as $optionValue => $optionLabel)
                                                        <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
                                                    @endforeach
                                                </select>
                                                @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                @break

                                            @case('textarea')
                                                <label class="form-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
                                                <textarea class="form-control @error($key) is-invalid @enderror" id="{{ $inputId }}" name="{{ $key }}" rows="3">{{ $current }}</textarea>
                                                @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                @break

                                            @case('secret')
                                                <label class="form-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
                                                <input type="password" class="form-control @error($key) is-invalid @enderror" id="{{ $inputId }}" name="{{ $key }}"
                                                       value="" autocomplete="new-password"
                                                       placeholder="{{ $field['saved'] ? __('setting::settings.secret_saved_placeholder') : __('setting::settings.secret_not_set') }}">
                                                @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                @if ($field['saved'])
                                                    <div class="form-text"><span class="badge text-bg-success">{{ __('setting::settings.secret_saved') }}</span></div>
                                                    <div class="form-check mt-1">
                                                        <input class="form-check-input" type="checkbox" id="clear_{{ $key }}" name="clear[{{ $key }}]" value="1">
                                                        <label class="form-check-label small" for="clear_{{ $key }}">{{ __('setting::settings.clear_saved') }}</label>
                                                    </div>
                                                @endif
                                                @break

                                            @case('file')
                                                <label class="form-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
                                                @if ($field['url'])
                                                    <div class="mb-2 d-flex align-items-center gap-3">
                                                        <img src="{{ $field['url'] }}" alt="{{ $field['label'] }}" class="settings-file-preview">
                                                        <div class="form-check">
                                                            <input class="form-check-input" type="checkbox" id="clear_{{ $key }}" name="clear[{{ $key }}]" value="1">
                                                            <label class="form-check-label small" for="clear_{{ $key }}">{{ __('setting::settings.remove_file') }}</label>
                                                        </div>
                                                    </div>
                                                @endif
                                                <input type="file" class="form-control @error($key) is-invalid @enderror" id="{{ $inputId }}" name="{{ $key }}"
                                                       @isset($field['accept']) accept="{{ $field['accept'] }}" @endisset>
                                                @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                @break

                                            @case('number')
                                                <label class="form-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
                                                <div class="input-group">
                                                    @if ($field['type'] === 'decimal')
                                                        <span class="input-group-text">{{ setting('general.currency_symbol', '৳') }}</span>
                                                    @endif
                                                    <input type="number" class="form-control @error($key) is-invalid @enderror" id="{{ $inputId }}" name="{{ $key }}"
                                                           value="{{ $current }}" min="0" step="{{ $field['type'] === 'decimal' ? '0.01' : '1' }}">
                                                    @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                @break

                                            @default
                                                <label class="form-label" for="{{ $inputId }}">{{ $field['label'] }}</label>
                                                <input type="{{ $field['input'] }}" class="form-control @error($key) is-invalid @enderror" id="{{ $inputId }}" name="{{ $key }}"
                                                       value="{{ $current }}">
                                                @error($key) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                        @endswitch

                                        @isset($field['help'])
                                            <div class="form-text">{{ $field['help'] }}</div>
                                        @endisset
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>

                        @if ($canEdit)
                            <div class="card-footer text-end">
                                <button type="submit" class="btn btn-primary">{{ __('setting::settings.save_group', ['group' => \Modules\Setting\Support\SettingSchema::groupNameLower($group)]) }}</button>
                            </div>
                        @endif
                    </form>
                </div>

            </div>
        </div>
    </div>
</div>
@endsection
