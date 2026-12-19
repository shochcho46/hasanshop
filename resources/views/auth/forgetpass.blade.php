{{-- Password recovery, step 1 (phase 10: storefront split layout). Route and field unchanged. --}}
@extends('storefront::layouts.shop')

@section('title', __('user::auth.forgot.title'))
@section('page', 'auth')
@section('main_class', 'page page--auth')
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-storefront::auth-split :title="__('user::auth.forgot.heading')" :subtitle="__('user::auth.forgot.subtitle')" :art="__('user::auth.forgot.art')">
        <form action="{{ route('searchUser') }}" method="post" class="authform" novalidate>
            @csrf
            <div class="field @error('email_or_phone') has-error @enderror">
                <label for="email_or_phone" class="field__label">{{ __('user::auth.mobile_or_email') }}</label>
                <input id="email_or_phone" type="text" name="email_or_phone" value="{{ old('email_or_phone') }}" class="input input--lg"
                       placeholder="01XXXXXXXXX" autocomplete="username" required autofocus @error('email_or_phone') aria-invalid="true" @enderror>
                @error('email_or_phone')<p class="field__error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn btn--primary btn--lg btn--block">{{ __('user::auth.forgot.send_code') }}</button>
        </form>
        <p class="authform__alt"><a href="{{ route('login') }}">{{ __('user::auth.forgot.back_to_login') }}</a></p>
    </x-storefront::auth-split>
@endsection
