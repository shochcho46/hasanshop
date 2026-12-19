@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.pickups.title')" :subtitle="__('courier::accounts.pickups.subtitle', ['name' => $account->name])"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.pickups.title') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.pickups.create'])
        <div class="row g-4">
            <div class="col-lg-6">
                <form action="{{ route('admin.courier.pickups.store') }}" method="post" class="card shadow-sm" style="border-radius:14px">
                    @csrf
                    @unless ($account->isLegacy())
                        <input type="hidden" name="account" value="{{ $account->id }}">
                    @endunless
                    <div class="card-body">
                        <p class="small text-body-secondary">{{ __('courier::accounts.pickups.help') }}</p>
                        @foreach (['pickup_name' => 100, 'pickup_phone' => 20] as $field => $max)
                            <div class="mb-3">
                                <label class="form-label" for="{{ $field }}">{{ __('courier::accounts.form.'.$field) }}</label>
                                <input type="text" id="{{ $field }}" name="{{ $field }}" class="form-control @error($field) is-invalid @enderror" value="{{ old($field, $defaults[$field]) }}" maxlength="{{ $max }}">
                                @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        @endforeach
                        <div class="mb-3">
                            <label class="form-label" for="pickup_address">{{ __('courier::accounts.form.pickup_address') }}</label>
                            <textarea id="pickup_address" name="pickup_address" rows="3" class="form-control @error('pickup_address') is-invalid @enderror" maxlength="250" required>{{ old('pickup_address', $defaults['pickup_address']) }}</textarea>
                            @error('pickup_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="note">{{ __('courier::accounts.pickups.note') }}</label>
                            <input type="text" id="note" name="note" class="form-control @error('note') is-invalid @enderror" value="{{ old('note') }}" maxlength="300">
                        </div>
                        <button type="submit" class="btn btn-primary" onclick="this.disabled = true; this.form.submit();"><i class="bi bi-truck"></i> {{ __('courier::accounts.pickups.submit') }}</button>
                    </div>
                </form>
            </div>
            @if ($reply = session('courier_reply'))
                <div class="col-lg-6">
                    <div class="card shadow-sm" style="border-radius:14px">
                        <div class="card-body">@include('courier::admin.partials.data', ['value' => $reply])</div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
