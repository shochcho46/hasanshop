{{-- Admin "set a new password" step (phase 11 restyle). The account comes from the verified reset session; no id is posted. --}}
@extends('auth.admin.layout')

@section('title', __('admin::auth.new_password_title'))
@section('subtitle', __('admin::auth.new_password_title'))

@section('content')
    <form action="{{ route('updatePassword') }}" method="post" novalidate>
        @csrf
        <div class="mb-3">
            <label for="password" class="form-label">{{ __('admin::auth.new_password') }}</label>
            <div class="input-group @error('password') has-validation @enderror">
                <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                       autocomplete="new-password" minlength="8" required autofocus placeholder="{{ __('admin::auth.new_password_placeholder') }}">
                <button type="button" class="input-group-text password-toggle" data-password-toggle aria-label="{{ __('admin::auth.show_password') }}" aria-controls="password">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </button>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mb-3">
            <label for="password_confirmation" class="form-label">{{ __('admin::auth.confirm_new_password') }}</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock" aria-hidden="true"></i></span>
                <input id="password_confirmation" type="password" name="password_confirmation" class="form-control"
                       autocomplete="new-password" required placeholder="{{ __('admin::auth.type_again') }}">
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-100" data-loading-text="{{ __('admin::auth.saving') }}">{{ __('admin::auth.update_password') }}</button>
    </form>
@endsection
