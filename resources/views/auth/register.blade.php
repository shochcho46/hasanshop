{{-- Customer registration (phase 10: storefront split layout). Fields and routes unchanged. --}}
@extends('storefront::layouts.shop')

@section('title', __('user::auth.register.title'))
@section('page', 'auth')
@section('main_class', 'page page--auth')
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-storefront::auth-split :title="__('user::auth.register.heading')" :subtitle="__('user::auth.register.subtitle')" :art="__('user::auth.register.art')">
        <form action="{{ route('storRegistration') }}" method="post" class="authform" novalidate>
            @csrf
            <div class="field @error('name') has-error @enderror">
                <label for="registerFullName" class="field__label">{{ __('user::auth.register.full_name') }}</label>
                <input id="registerFullName" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="input input--lg" autofocus
                       @error('name') aria-invalid="true" @enderror>
                @error('name')<p class="field__error">{{ $message }}</p>@enderror
            </div>

            <div class="field @error('phone') has-error @enderror">
                <label for="phone" class="field__label">{{ __('user::auth.register.mobile') }}</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required maxlength="20" inputmode="tel"
                       placeholder="01XXXXXXXXX" autocomplete="tel" class="input input--lg" @error('phone') aria-invalid="true" @enderror>
                @error('phone')<p class="field__error">{{ $message }}</p>@enderror
            </div>

            <div class="field @error('email') has-error @enderror">
                <label for="registerEmail" class="field__label">{{ __('user::auth.register.email') }} <span class="muted">{{ __('user::auth.register.optional') }}</span></label>
                <input id="registerEmail" type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" class="input input--lg"
                       @error('email') aria-invalid="true" @enderror>
                @error('email')<p class="field__error">{{ $message }}</p>@enderror
            </div>

            <div class="field @error('password') has-error @enderror">
                <label for="registerPassword" class="field__label">{{ __('user::auth.password') }}</label>
                <input id="registerPassword" type="password" name="password" required minlength="8" autocomplete="new-password" class="input input--lg"
                       aria-describedby="pw-hint" @error('password') aria-invalid="true" @enderror>
                <p class="field__hint" id="pw-hint">{{ __('user::auth.register.password_hint') }}</p>
                @error('password')<p class="field__error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password_confirmation" class="field__label">{{ __('user::auth.register.confirm_password') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="input input--lg">
            </div>

            <button type="submit" class="btn btn--primary btn--lg btn--block">{{ __('user::auth.register.submit') }}</button>
        </form>

        <p class="authform__alt">{{ __('user::auth.register.have_account') }} <a href="{{ route('login') }}">{{ __('user::auth.register.log_in') }}</a></p>
    </x-storefront::auth-split>
@endsection
