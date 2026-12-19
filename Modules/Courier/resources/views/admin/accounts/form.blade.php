@extends('layouts.app')

@section('content')
@php
    $editing = $account->exists;
    $title = $editing ? __('courier::accounts.accounts.edit') : __('courier::accounts.accounts.create');
@endphp
<x-admin.page-header :title="$title"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.accounts.title') => route('admin.courier.accounts.index'), $title => null]" />

<div class="app-content">
    <div class="container-fluid">
        <form action="{{ $editing ? route('admin.courier.accounts.update', $account) : route('admin.courier.accounts.store') }}" method="post" class="row g-4" autocomplete="off">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <div class="col-lg-7">
                <div class="card shadow-sm" style="border-radius:14px">
                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger small">
                                <ul class="mb-0 ps-3">
                                    @foreach ($errors->all() as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label class="form-label" for="driver">{{ __('courier::accounts.accounts.driver') }}</label>
                            @if ($editing)
                                <input type="text" id="driver" class="form-control" value="{{ $drivers[$account->driver] ?? $account->driverLabel() }}" disabled>
                            @else
                                <select id="driver" name="driver" class="form-select @error('driver') is-invalid @enderror" required>
                                    @foreach ($drivers as $value => $label)
                                        <option value="{{ $value }}" @selected(old('driver', $account->driver) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="name">{{ __('courier::accounts.accounts.name') }}</label>
                            <input type="text" id="name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $account->name) }}" required maxlength="100">
                            <div class="form-text">{{ __('courier::accounts.form.name_help') }}</div>
                        </div>

                        <div class="row g-3 mb-3">
                            @foreach (['api_key', 'secret_key'] as $field)
                                <div class="col-md-6">
                                    <label class="form-label" for="{{ $field }}">{{ __('courier::accounts.form.'.$field) }}</label>
                                    {{-- Secrets are never rendered back; empty keeps the saved value. --}}
                                    <input type="password" id="{{ $field }}" name="{{ $field }}" class="form-control font-monospace @error($field) is-invalid @enderror" value=""
                                           autocomplete="new-password" maxlength="255" @unless ($editing) required @endunless
                                           placeholder="{{ $editing && $account->hasCredential($field) ? __('courier::accounts.form.secret_saved') : '' }}">
                                    @if ($editing && $account->hasCredential($field))
                                        <div class="form-text">{{ __('courier::accounts.form.secret_saved') }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="base_url">{{ __('courier::accounts.form.base_url') }}</label>
                            <input type="url" id="base_url" name="base_url" class="form-control font-monospace @error('base_url') is-invalid @enderror" value="{{ old('base_url', $account->base_url) }}" maxlength="255" placeholder="{{ $defaultBaseUrl }}">
                            <div class="form-text">{{ __('courier::accounts.form.base_url_help', ['url' => $defaultBaseUrl]) }}</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="webhook_token">{{ __('courier::accounts.form.webhook_token') }}</label>
                            <input type="password" id="webhook_token" name="webhook_token" class="form-control font-monospace @error('webhook_token') is-invalid @enderror" value=""
                                   autocomplete="new-password" minlength="16" maxlength="255"
                                   placeholder="{{ $editing && filled($account->webhook_token) ? __('courier::accounts.form.secret_saved') : '' }}">
                            <div class="form-text">{{ __('courier::accounts.form.webhook_token_help') }}</div>
                        </div>

                        <div class="form-check form-switch mb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $account->is_active))>
                            <label class="form-check-label" for="is_active">{{ __('courier::accounts.form.is_active') }}</label>
                        </div>
                        <div class="form-check form-switch">
                            <input type="hidden" name="is_default" value="0">
                            <input class="form-check-input" type="checkbox" role="switch" id="is_default" name="is_default" value="1" @checked(old('is_default', $account->is_default))>
                            <label class="form-check-label" for="is_default">{{ __('courier::accounts.form.is_default') }}</label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card shadow-sm" style="border-radius:14px">
                    <div class="card-header"><div class="card-title">{{ __('courier::accounts.form.pickup') }}</div></div>
                    <div class="card-body">
                        @foreach (['pickup_name' => 100, 'pickup_phone' => 20] as $field => $max)
                            <div class="mb-3">
                                <label class="form-label" for="{{ $field }}">{{ __('courier::accounts.form.'.$field) }}</label>
                                <input type="text" id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $account->setting($field)) }}" maxlength="{{ $max }}">
                            </div>
                        @endforeach
                        <div class="mb-0">
                            <label class="form-label" for="pickup_address">{{ __('courier::accounts.form.pickup_address') }}</label>
                            <textarea id="pickup_address" name="pickup_address" rows="3" class="form-control @error('pickup_address') is-invalid @enderror" maxlength="250">{{ old('pickup_address', $account->setting('pickup_address')) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-3">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> {{ __('courier::accounts.form.save') }}</button>
                    <a href="{{ route('admin.courier.accounts.index') }}" class="btn btn-outline-secondary">{{ __('courier::accounts.form.cancel') }}</a>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
