{{--
    Password recovery, step 2: the 6-digit code (phase 10: storefront split layout).
    Posts otp[] (6 digits) to validateUserOtp; the account is tracked in the server-side session only.
--}}
@extends('storefront::layouts.shop')

@section('title', __('user::auth.otp.title'))
@section('page', 'auth')
@section('main_class', 'page page--auth')
@push('meta')<meta name="robots" content="noindex">@endpush

@section('content')
    <x-storefront::auth-split :title="__('user::auth.otp.heading')" :subtitle="__('user::auth.otp.subtitle')" :art="__('user::auth.otp.art')">
        <form action="{{ route('validateUserOtp') }}" method="post" class="authform" novalidate>
            @csrf
            <fieldset class="otp" data-otp>
                <legend class="field__label">{{ __('user::auth.otp.code') }}</legend>
                @for ($i = 1; $i <= 6; $i++)
                    <input class="input otp__digit" type="text" name="otp[]" inputmode="numeric" pattern="[0-9]" maxlength="1" required
                           autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}" aria-label="{{ __('user::auth.otp.digit', ['number' => bn_digits($i)]) }}" @if ($i === 1) autofocus @endif>
                @endfor
            </fieldset>
            <button type="submit" class="btn btn--primary btn--lg btn--block">{{ __('user::auth.otp.verify') }}</button>
        </form>

        <div class="otp__resend" data-otp-timer="{{ (int) config('app.otp_time_count', 150) }}">
            <p class="muted" data-otp-wait>{!! __('user::auth.otp.resend_in', ['time' => '<span data-otp-countdown>'.e(bn_digits(gmdate('i:s', (int) config('app.otp_time_count', 150)))).'</span>']) !!}</p>
            <form action="{{ route('userOtpLoad') }}" method="post" data-otp-resend>
                @csrf
                <button type="submit" class="linkbtn">{{ __('user::auth.otp.send_new') }}</button>
            </form>
        </div>
        <p class="authform__alt"><a href="{{ route('forgetMyPass') }}">{{ __('user::auth.otp.different') }}</a></p>
    </x-storefront::auth-split>
@endsection
