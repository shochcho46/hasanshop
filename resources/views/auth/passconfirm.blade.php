{{-- Password recovery, step 3: the new password (phase 10: storefront split layout). Route and fields unchanged. --}}
@extends('storefront::layouts.shop')

@section('title', __('user::auth.new_password.title'))
@section('page', 'auth')
@section('main_class', 'page page--auth')
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-storefront::auth-split :title="__('user::auth.new_password.heading')" :subtitle="__('user::auth.new_password.subtitle')" :art="__('user::auth.new_password.art')">
        <form action="{{ route('updateUserPassword') }}" method="post" class="authform" novalidate>
            @csrf
            <div class="field @error('password') has-error @enderror">
                <label for="password" class="field__label">{{ __('user::auth.new_password.password') }}</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="input input--lg" autofocus
                       @error('password') aria-invalid="true" @enderror>
                @error('password')<p class="field__error">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password_confirmation" class="field__label">{{ __('user::auth.new_password.confirm') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input input--lg">
            </div>
            <button type="submit" class="btn btn--primary btn--lg btn--block">{{ __('user::auth.new_password.submit') }}</button>
        </form>
    </x-storefront::auth-split>
@endsection
