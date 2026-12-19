{{-- Admin reset-code step (phase 11 restyle). The account comes from the reset session; no id is posted. --}}
@extends('auth.admin.layout')

@section('title', __('admin::auth.otp_title'))
@section('subtitle', __('admin::auth.otp_subtitle'))

@section('content')
    <p class="small text-body-secondary">{{ __('admin::auth.otp_intro') }}</p>
    <form action="{{ route('validateOtp') }}" method="post" novalidate>
        @csrf
        <fieldset class="mb-3">
            <legend class="form-label fs-6">{{ __('admin::auth.verification_code') }}</legend>
            <div id="otp" class="otp-inputs d-flex justify-content-between gap-2">
                @for ($i = 1; $i <= 6; $i++)
                    <input class="form-control text-center fw-semibold" type="text" name="otp[]" inputmode="numeric" pattern="[0-9]"
                           maxlength="1" required autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}" aria-label="{{ __('admin::auth.digit', ['number' => bn_digits($i)]) }}" @if ($i === 1) autofocus @endif>
                @endfor
            </div>
        </fieldset>
        <button type="submit" class="btn btn-primary w-100" data-loading-text="{{ __('admin::auth.checking') }}">{{ __('admin::auth.verify_code') }}</button>
    </form>

    <div class="text-center small mt-3">
        <span id="otp-timer">{!! __('admin::auth.resend_in', ['time' => '<span id="otp-countdown">'.e(bn_digits('1:00')).'</span>']) !!}</span>
        <form id="otp-resend" action="{{ route('otpLoad') }}" method="post" class="d-none">
            @csrf
            <button type="submit" class="btn btn-link btn-sm p-0" data-loading-text="{{ __('admin::auth.sending') }}">{{ __('admin::auth.send_new_code') }}</button>
        </form>
    </div>
@endsection

@push('auth-js')
<script>
    (function () {
        var inputs = Array.prototype.slice.call(document.querySelectorAll('#otp > input'));
        inputs.forEach(function (input, i) {
            input.addEventListener('input', function () {
                input.value = input.value.replace(/\D/g, '').slice(0, 1);
                if (input.value !== '' && i < inputs.length - 1) { inputs[i + 1].focus(); }
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Backspace' && input.value === '' && i > 0) { inputs[i - 1].focus(); }
            });
            input.addEventListener('paste', function (event) {
                var digits = ((event.clipboardData || window.clipboardData).getData('text') || '').replace(/\D/g, '').slice(0, inputs.length);
                if (!digits) { return; }
                event.preventDefault();
                digits.split('').forEach(function (d, k) { if (inputs[k]) { inputs[k].value = d; } });
                inputs[Math.min(digits.length, inputs.length) - 1].focus();
            });
        });

        var bn = {{ app()->getLocale() === 'bn' ? 'true' : 'false' }};
        var localDigits = function (s) { return bn ? s.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : s; };
        var seconds = 60;
        var countdown = document.getElementById('otp-countdown');
        var timer = setInterval(function () {
            seconds--;
            countdown.textContent = localDigits(Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0'));
            if (seconds <= 0) {
                clearInterval(timer);
                document.getElementById('otp-timer').classList.add('d-none');
                document.getElementById('otp-resend').classList.remove('d-none');
            }
        }, 1000);
    })();
</script>
@endpush
