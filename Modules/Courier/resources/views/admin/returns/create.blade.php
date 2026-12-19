@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.returns.create')"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.returns.title') => route('admin.courier.returns.index', $query), __('courier::accounts.returns.create') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.returns.create'])
        <form action="{{ route('admin.courier.returns.store') }}" method="post" class="card shadow-sm" style="border-radius:14px; max-width:720px">
            @csrf
            @unless ($account->isLegacy())
                <input type="hidden" name="account" value="{{ $account->id }}">
            @endunless
            <div class="card-body">
                <p class="small text-body-secondary">{{ __('courier::accounts.returns.identifier_help') }}</p>
                <div class="row g-3 mb-3">
                    @foreach (['consignment_id', 'invoice', 'tracking_code'] as $field)
                        <div class="col-md-4">
                            <label class="form-label" for="{{ $field }}">{{ __('courier::accounts.returns.'.$field) }}</label>
                            <input type="text" id="{{ $field }}" name="{{ $field }}" class="form-control font-monospace @error($field) is-invalid @enderror" value="{{ old($field, $prefill[$field] ?? '') }}" maxlength="100">
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                </div>
                <div class="mb-3">
                    <label class="form-label" for="reason">{{ __('courier::accounts.returns.reason') }}</label>
                    <input type="text" id="reason" name="reason" class="form-control @error('reason') is-invalid @enderror" value="{{ old('reason') }}" maxlength="300">
                </div>
                <button type="submit" class="btn btn-warning" onclick="this.disabled = true; this.form.submit();"><i class="bi bi-arrow-return-left"></i> {{ __('courier::accounts.returns.submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
