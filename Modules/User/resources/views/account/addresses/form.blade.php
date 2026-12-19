@extends('user::layouts.account')

@section('title', $address->exists ? __('user::account.addresses.edit_title') : __('user::account.addresses.add'))

@section('account')
    <div class="acc-card acc-form" data-enter>
        <form method="POST" novalidate data-submit-lock
              action="{{ $address->exists ? route('account.addresses.update', $address) : route('account.addresses.store') }}">
            @csrf
            @if ($address->exists) @method('PUT') @endif

            <fieldset class="field @error('label') has-error @enderror">
                <legend class="field__label">{{ __('user::account.addresses.label') }}</legend>
                <div class="seg-chips">
                    @foreach (\Modules\User\Models\CustomerAddress::LABELS as $label)
                        <label class="seg-chip">
                            <input type="radio" name="label" id="label_{{ $label }}" value="{{ $label }}" @checked(old('label', $address->label) === $label)>
                            <span><x-storefront::icon :name="$label === 'Office' ? 'briefcase' : ($label === 'Home' ? 'home' : 'pin')" :size="16" /> {{ \Modules\User\Models\CustomerAddress::labelName($label) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('label')<p class="field__error">{{ $message }}</p>@enderror
            </fieldset>

            <div class="form-grid">
                <div class="field @error('recipient_name') has-error @enderror">
                    <label for="recipient_name" class="field__label">{{ __('user::account.addresses.recipient_name') }}</label>
                    <input id="recipient_name" name="recipient_name" type="text" required maxlength="255" autocomplete="name" class="input input--lg"
                           value="{{ old('recipient_name', $address->recipient_name ?? auth()->user()->name) }}"
                           @error('recipient_name') aria-invalid="true" aria-describedby="recipient_name-error" @enderror>
                    @error('recipient_name')<p class="field__error" id="recipient_name-error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('phone') has-error @enderror">
                    <label for="phone" class="field__label">{{ __('user::account.addresses.mobile') }}</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" required maxlength="20" placeholder="01XXXXXXXXX" autocomplete="tel" class="input input--lg"
                           value="{{ old('phone', $address->phone ?? auth()->user()->phone) }}"
                           @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                    @error('phone')<p class="field__error" id="phone-error">{{ $message }}</p>@enderror
                </div>
                <div class="field form-grid__full @error('address_line') has-error @enderror">
                    <label for="address_line" class="field__label">{{ __('user::account.addresses.address') }}</label>
                    <textarea id="address_line" name="address_line" rows="3" required maxlength="1000" autocomplete="street-address" class="input input--lg"
                              placeholder="{{ __('user::account.addresses.address_placeholder') }}" @error('address_line') aria-invalid="true" aria-describedby="address_line-error" @enderror>{{ old('address_line', $address->address_line) }}</textarea>
                    @error('address_line')<p class="field__error" id="address_line-error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('area') has-error @enderror">
                    <label for="area" class="field__label">{{ __('user::account.addresses.area') }} <span class="muted">{{ __('user::account.addresses.optional') }}</span></label>
                    <input id="area" name="area" type="text" maxlength="120" class="input" value="{{ old('area', $address->area) }}" @error('area') aria-invalid="true" @enderror>
                    @error('area')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('city') has-error @enderror">
                    <label for="city" class="field__label">{{ __('user::account.addresses.city') }} <span class="muted">{{ __('user::account.addresses.optional') }}</span></label>
                    <input id="city" name="city" type="text" maxlength="120" class="input" value="{{ old('city', $address->city) }}" @error('city') aria-invalid="true" @enderror>
                    @error('city')<p class="field__error">{{ $message }}</p>@enderror
                </div>
                <div class="field @error('zone') has-error @enderror">
                    <label for="zone" class="field__label">{{ __('user::account.addresses.zone') }} <span class="muted">{{ __('user::account.addresses.optional') }}</span></label>
                    <select id="zone" name="zone" class="input" @error('zone') aria-invalid="true" @enderror>
                        <option value="">{{ __('user::account.addresses.not_specified') }}</option>
                        @foreach (\Modules\User\Models\CustomerAddress::ZONES as $value => $text)
                            <option value="{{ $value }}" @selected(old('zone', $address->zone) === $value)>{{ __('user::account.addresses.zones.'.$value) }}</option>
                        @endforeach
                    </select>
                    @error('zone')<p class="field__error">{{ $message }}</p>@enderror
                </div>
            </div>

            <label class="check acc-check">
                <input type="checkbox" name="is_default" id="is_default" value="1" @checked(old('is_default', $address->is_default))>
                <span>{{ __('user::account.addresses.use_default') }}</span>
            </label>

            <div class="acc-actions">
                <button type="submit" class="btn btn--primary btn--lg"><span class="btn__label">{{ $address->exists ? __('user::account.addresses.save_changes') : __('user::account.addresses.save') }}</span></button>
                <a href="{{ route('account.addresses.index') }}" class="btn btn--ghost btn--lg">{{ __('user::account.addresses.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
