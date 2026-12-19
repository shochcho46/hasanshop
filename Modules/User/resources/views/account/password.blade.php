@extends('user::layouts.account')

@section('title', __('user::account.password.title'))

@section('account')
    <div class="acc-card acc-form" data-enter>
        <form method="POST" action="{{ route('account.password.update') }}" novalidate data-submit-lock>
            @csrf
            @method('PUT')

            <div class="field @error('current_password') has-error @enderror">
                <label for="current_password" class="field__label">{{ __('user::account.password.current') }}</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="input input--lg"
                       @error('current_password') aria-invalid="true" aria-describedby="current_password-error" @enderror>
                @error('current_password')<p class="field__error" id="current_password-error">{{ $message }}</p>@enderror
            </div>

            <div class="field @error('password') has-error @enderror">
                <label for="password" class="field__label">{{ __('user::account.password.new') }}</label>
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" class="input input--lg"
                       aria-describedby="password-hint @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                <p class="field__hint" id="password-hint">{{ __('user::account.password.hint') }}</p>
                @error('password')<p class="field__error" id="password-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="password_confirmation" class="field__label">{{ __('user::account.password.confirm') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input input--lg">
            </div>

            <div class="acc-actions">
                <button type="submit" class="btn btn--primary btn--lg"><x-storefront::icon name="lock" :size="18" /> <span class="btn__label">{{ __('user::account.password.submit') }}</span></button>
            </div>
        </form>
    </div>
@endsection
