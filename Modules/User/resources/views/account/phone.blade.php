@extends('user::layouts.account')

@section('title', __('user::account.phone.title'))

@section('account')
    @unless ($smsConfigured)
        <div class="acc-alert acc-alert--warning" role="status">
            <span class="acc-alert__icon" aria-hidden="true"><x-storefront::icon name="alert" :size="18" /></span>
            <span>{{ __('user::account.phone.sms_off') }}</span>
        </div>
    @endunless

    <div class="acc-card acc-form" data-enter>
        <div class="phone-status">
            <span class="phone-status__icon {{ $user->phone_verified_at ? 'is-ok' : '' }}" aria-hidden="true"><x-storefront::icon :name="$user->phone_verified_at ? 'badge-check' : 'phone'" :size="24" /></span>
            <div>
                <p class="phone-status__line">{{ __('user::account.phone.on_account') }} <strong>{{ $user->phone }}</strong>
                    <span class="spill {{ $user->phone_verified_at ? 'spill--delivered' : 'spill--pending' }}">{{ $user->phone_verified_at ? __('user::account.phone.verified') : __('user::account.phone.not_verified') }}</span>
                </p>
                <p class="muted">{{ __('user::account.phone.why') }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('account.phone.send') }}" class="inline-form" novalidate data-submit-lock>
            @csrf
            <div class="field @error('new_phone') has-error @enderror">
                <label for="new_phone" class="field__label">
                    {{ $user->phone_verified_at ? __('user::account.phone.new_number') : __('user::account.phone.new_number_or_current') }}
                </label>
                <input id="new_phone" name="new_phone" type="tel" inputmode="tel" maxlength="20" placeholder="01XXXXXXXXX" autocomplete="tel"
                       value="{{ old('new_phone') }}" class="input input--lg" @error('new_phone') aria-invalid="true" aria-describedby="new_phone-error" @enderror>
                @error('new_phone')<p class="field__error" id="new_phone-error">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn btn--ghost btn--lg"><span class="btn__label">{{ __('user::account.phone.send_code') }}</span></button>
        </form>
    </div>

    @if ($pendingPhone)
        <div class="acc-card acc-form acc-card--glow" data-enter>
            <form method="POST" action="{{ route('account.phone.verify') }}" class="inline-form" novalidate data-submit-lock>
                @csrf
                <div class="field @error('code') has-error @enderror">
                    <label for="code" class="field__label">{{ __('user::account.phone.code_sent_to', ['phone' => $pendingPhone]) }}</label>
                    <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" class="input input--lg input--code"
                           placeholder="••••••" @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                    @error('code')<p class="field__error" id="code-error">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn btn--primary btn--lg"><span class="btn__label">{{ __('user::account.phone.verify') }}</span></button>
            </form>
        </div>
    @else
        @error('code')
            <div class="acc-alert acc-alert--error" role="alert">
                <span class="acc-alert__icon" aria-hidden="true"><x-storefront::icon name="x-circle" :size="18" /></span>
                <span>{{ $message }}</span>
            </div>
        @enderror
    @endif
@endsection
