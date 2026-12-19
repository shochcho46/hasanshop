{{-- Admin "forgot password" step 1 (phase 11 restyle). Posts to findUser; behaviour unchanged. --}}
@extends('auth.admin.layout')

@section('title', __('admin::auth.forgot_title'))
@section('subtitle', __('admin::auth.forgot_subtitle'))

@section('content')
    <p class="small text-body-secondary">{{ __('admin::auth.forgot_intro') }}</p>
    <form action="{{ route('findUser') }}" method="post" novalidate>
        @csrf
        <div class="mb-3">
            <label for="email_or_phone" class="form-label">{{ __('admin::auth.email_or_mobile') }}</label>
            <div class="input-group @error('email_or_phone') has-validation @enderror">
                <span class="input-group-text"><i class="bi bi-person" aria-hidden="true"></i></span>
                <input id="email_or_phone" type="text" name="email_or_phone" value="{{ old('email_or_phone') }}"
                       class="form-control @error('email_or_phone') is-invalid @enderror" autocomplete="username" autofocus required
                       placeholder="{{ __('admin::auth.email_or_mobile_placeholder') }}">
                @error('email_or_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-100" data-loading-text="{{ __('admin::auth.sending_code') }}">{{ __('admin::auth.send_reset_code') }}</button>
    </form>
@endsection
