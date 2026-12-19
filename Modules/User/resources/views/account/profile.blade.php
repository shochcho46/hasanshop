@extends('user::layouts.account')

@section('title', __('user::account.profile.title'))

@section('account')
    <div class="acc-card acc-form" data-enter>
        <form method="POST" action="{{ route('account.profile.update') }}" novalidate data-submit-lock>
            @csrf
            @method('PUT')

            <div class="field @error('name') has-error @enderror">
                <label for="name" class="field__label">{{ __('user::account.profile.full_name') }}</label>
                <input id="name" name="name" type="text" class="input input--lg" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name"
                       @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name')<p class="field__error" id="name-error">{{ $message }}</p>@enderror
            </div>

            <div class="field @error('email') has-error @enderror">
                <label for="email" class="field__label">{{ __('user::account.profile.email') }} <span class="muted">{{ __('user::account.profile.optional') }}</span></label>
                <input id="email" name="email" type="email" class="input input--lg" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" inputmode="email"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="field__error" id="email-error">{{ $message }}</p>@enderror
            </div>

            <div class="field">
                <label for="phone" class="field__label">{{ __('user::account.profile.mobile') }}</label>
                <div class="input-badge">
                    <input id="phone" type="text" class="input input--lg" value="{{ $user->phone }}" readonly aria-describedby="phoneHelp">
                    <span class="spill {{ $user->phone_verified_at ? 'spill--delivered' : 'spill--pending' }}">{{ $user->phone_verified_at ? __('user::account.profile.verified') : __('user::account.profile.not_verified') }}</span>
                </div>
                <p id="phoneHelp" class="field__hint">
                    {{ $user->phone_verified_at ? __('user::account.profile.verified_hint') : __('user::account.profile.not_verified_hint') }}
                    {!! __('user::account.profile.change_hint', ['link' => '<a href="'.e(route('account.phone.show')).'">'.e(__('user::account.profile.verify_new')).'</a>']) !!}
                </p>
            </div>

            <div class="acc-actions">
                <button type="submit" class="btn btn--primary btn--lg"><span class="btn__label">{{ __('user::account.profile.save') }}</span></button>
            </div>
        </form>
    </div>
@endsection
