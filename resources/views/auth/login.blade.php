{{-- Customer login (phase 10: storefront split layout). Fields and routes unchanged. --}}
@extends('storefront::layouts.shop')

@section('title', __('user::auth.login.title'))
@section('page', 'auth')
@section('main_class', 'page page--auth')
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-storefront::auth-split :title="__('user::auth.login.heading')" :subtitle="__('user::auth.login.subtitle')" :art="__('user::auth.login.art')">
        @if ($errors->any() && ! $errors->has('email_or_phone') && ! $errors->has('password'))
            <div class="alert alert--error" role="alert">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('loginCheck') }}" method="post" class="authform" novalidate>
            @csrf
            <div class="field @error('email_or_phone') has-error @enderror">
                <label for="email_or_phone" class="field__label">{{ __('user::auth.mobile_or_email') }}</label>
                <input id="email_or_phone" type="text" name="email_or_phone" value="{{ old('email_or_phone') }}" class="input input--lg"
                       placeholder="01XXXXXXXXX" autocomplete="username" inputmode="email" required autofocus
                       @error('email_or_phone') aria-invalid="true" aria-describedby="eop-error" @enderror>
                @error('email_or_phone')<p class="field__error" id="eop-error">{{ $message }}</p>@enderror
            </div>

            <div class="field @error('password') has-error @enderror">
                <label for="loginPassword" class="field__label">{{ __('user::auth.password') }}</label>
                <input id="loginPassword" type="password" name="password" required autocomplete="current-password" class="input input--lg"
                       @error('password') aria-invalid="true" aria-describedby="pw-error" @enderror>
                @error('password')<p class="field__error" id="pw-error">{{ $message }}</p>@enderror
            </div>

            <div class="authform__row">
                <label class="check"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> <span>{{ __('user::auth.login.remember') }}</span></label>
                <a href="{{ route('forgetMyPass') }}">{{ __('user::auth.login.forgot') }}</a>
            </div>

            <button type="submit" class="btn btn--primary btn--lg btn--block">{{ __('user::auth.login.submit') }}</button>
        </form>

        @if ($registrationEnabled ?? true)
            <p class="authform__alt">{{ __('user::auth.login.new_here') }} <a href="{{ route('registration') }}">{{ __('user::auth.login.create_account') }}</a></p>
        @endif
        <p class="authform__note"><x-storefront::icon name="sparkle" :size="16" /> {{ __('user::auth.login.guest_note') }}</p>
    </x-storefront::auth-split>
@endsection
