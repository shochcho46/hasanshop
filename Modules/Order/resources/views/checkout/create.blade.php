{{--
    One-page checkout (phase 10 design). Field names, the hidden idempotency_key and the quote endpoint are
    unchanged; the server re-prices everything. $savedAddresses comes from the storefront's
    CheckoutAddressesComposer (logged-in customers only).
--}}
@extends('order::layouts.shop')

@section('title', __('order::checkout.title'))
@section('page', 'checkout')

@php
    $fieldOrder = ['name', 'phone', 'address', 'zone', 'payment_method', 'note'];
    $firstError = collect($fieldOrder)->first(fn ($field) => $errors->has($field));
    $selectedZone = old('zone', $prefill['zone']);
    $selectedMethod = old('payment_method', array_key_first($paymentMethods));
    $savedAddresses = $savedAddresses ?? [];
    $methodIcons = ['cod' => 'cash', 'online' => 'shield'];
    $methodHints = __('order::checkout.method_hints');
@endphp

@section('content')
    <div class="flow flow--checkout wrap">
        {{-- Calm motion only: a still-ish aurora behind the heading, CSS rises for the field groups. --}}
        <header class="flow__head flow-hero has-backdrop">
            <x-storefront::backdrop :orbs="false" />
            <ol class="steps" aria-label="{{ __('order::checkout.progress') }}">
                <li class="is-done"><a href="{{ route('shop.cart.index') }}">{{ __('order::checkout.step_cart') }}</a></li>
                <li class="is-current" aria-current="step">{{ __('order::checkout.step_details') }}</li>
                <li>{{ __('order::checkout.step_done') }}</li>
            </ol>
            <h1 class="flow__title">{{ __('order::checkout.title') }}</h1>
            <p class="flow__lead">{{ __('order::checkout.lead') }}</p>
        </header>

        {{-- Mobile: collapsible summary on top. --}}
        <details class="msummary">
            <summary>
                <span><x-storefront::icon name="bag" :size="18" /> {{ __('order::checkout.summary_count', ['count' => localized_number($summary->count())]) }}</span>
                <strong data-quote-payable>{{ money($summary->payable->toDecimal()) }}</strong>
            </summary>
            <ul class="mini-lines">
                @foreach ($summary->lines as $line)
                    <li><span>{{ $line->product->tr('name') }} <span class="muted">× {{ localized_number($line->quantity) }}</span></span><span>{{ money($line->lineTotal->toDecimal()) }}</span></li>
                @endforeach
            </ul>
        </details>

        @if ($errors->any())
            <div class="alert alert--error" role="alert" tabindex="-1" data-error-summary>
                <p><strong>{{ trans_choice('order::checkout.check_fields', $errors->count()) }}</strong></p>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @foreach ($summary->notices as $notice)
            <div class="alert alert--warn" role="status">{{ $notice }}</div>
        @endforeach

        <form method="POST" action="{{ route('shop.checkout.store') }}" id="checkout-form" class="flow__grid" novalidate data-checkout>
            @csrf
            <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

            <div class="flow__main">
                @if ($savedAddresses !== [])
                    <fieldset class="panel js-only rise" style="--i: 0">
                        <legend class="panel__title">{{ __('order::checkout.saved_addresses') }}</legend>
                        <div class="choice-grid">
                            @foreach ($savedAddresses as $address)
                                <label class="choice choice--address">
                                    <input type="radio" name="saved_address" form="saved-address-picker" value="{{ $address['id'] }}" data-address
                                           data-name="{{ $address['name'] }}" data-phone="{{ $address['phone'] }}"
                                           data-address-text="{{ $address['address'] }}" data-zone="{{ $address['zone'] }}"
                                           @checked($address['is_default'] && ! old('name'))>
                                    <span class="choice__body">
                                        <span class="choice__title">{{ $address['label'] }} @if ($address['is_default'])<span class="pill">{{ __('order::checkout.default') }}</span>@endif</span>
                                        <span class="choice__text">{{ $address['name'] }} · {{ $address['phone'] }}</span>
                                        <span class="choice__text">{{ $address['address'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        <p class="muted">{{ __('order::checkout.saved_address_hint') }}</p>
                    </fieldset>
                @endif

                <fieldset class="panel rise" style="--i: 1">
                    <legend class="panel__title">{{ __('order::checkout.delivery_details') }}</legend>

                    <div class="field @error('name') has-error @enderror">
                        <label class="field__label" for="name">{{ __('order::checkout.full_name') }}</label>
                        <input class="input input--lg" type="text" id="name" name="name" maxlength="100" required autocomplete="name"
                               value="{{ old('name', $prefill['name']) }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                               @if ($firstError === 'name') autofocus @endif>
                        @error('name')<p class="field__error" id="name-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field @error('phone') has-error @enderror">
                        <label class="field__label" for="phone">{{ __('order::checkout.mobile_number') }}</label>
                        <input class="input input--lg" type="tel" id="phone" name="phone" maxlength="20" required inputmode="tel" autocomplete="tel"
                               placeholder="01XXXXXXXXX" value="{{ old('phone', $prefill['phone']) }}" aria-describedby="phone-hint @error('phone') phone-error @enderror"
                               @error('phone') aria-invalid="true" @enderror @if ($firstError === 'phone') autofocus @endif>
                        <p class="field__hint" id="phone-hint">{{ __('order::checkout.phone_hint') }}</p>
                        @error('phone')<p class="field__error" id="phone-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="field @error('address') has-error @enderror">
                        <label class="field__label" for="address">{{ __('order::checkout.full_address') }}</label>
                        <textarea class="input input--lg" id="address" name="address" rows="3" maxlength="500" required autocomplete="street-address"
                                  placeholder="{{ __('order::checkout.address_placeholder') }}" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror
                                  @if ($firstError === 'address') autofocus @endif>{{ old('address', $prefill['address']) }}</textarea>
                        @error('address')<p class="field__error" id="address-error">{{ $message }}</p>@enderror
                    </div>

                    @if ($locationBased)
                        <fieldset class="field @error('zone') has-error @enderror" data-quote-url="{{ route('shop.checkout.quote') }}" data-zone-group>
                            <legend class="field__label">{{ __('order::checkout.delivery_area') }}</legend>
                            <div class="segmented">
                                @foreach ($zones as $key => $zone)
                                    <label class="segmented__opt">
                                        <input type="radio" name="zone" value="{{ $key }}" required @checked($selectedZone === $key)
                                               @if ($firstError === 'zone' && $loop->first) autofocus @endif>
                                        <span>{{ $zone['label'] }} <small>{{ money($zone['fee']) }}</small></span>
                                    </label>
                                @endforeach
                            </div>
                            @error('zone')<p class="field__error">{{ $message }}</p>@enderror
                        </fieldset>
                    @endif

                    <details class="note" @if (old('note') || $errors->has('note')) open @endif>
                        <summary>{{ __('order::checkout.add_note') }} <span class="muted">{{ __('order::checkout.optional') }}</span></summary>
                        <div class="field @error('note') has-error @enderror">
                            <label class="sr-only" for="note">{{ __('order::checkout.order_note') }}</label>
                            <textarea class="input" id="note" name="note" rows="2" maxlength="500" placeholder="{{ __('order::checkout.note_placeholder') }}"
                                      @if ($firstError === 'note') autofocus @endif>{{ old('note') }}</textarea>
                            @error('note')<p class="field__error">{{ $message }}</p>@enderror
                        </div>
                    </details>
                </fieldset>

                <fieldset class="panel rise @error('payment_method') has-error @enderror" style="--i: 2">
                    <legend class="panel__title">{{ __('order::checkout.payment_method') }}</legend>
                    @forelse ($paymentMethods as $method => $label)
                        <label class="choice choice--pay">
                            <input type="radio" name="payment_method" value="{{ $method }}" @checked($selectedMethod === $method)
                                   @if ($firstError === 'payment_method' && $loop->first) autofocus @endif>
                            <span class="choice__icon" aria-hidden="true"><x-storefront::icon :name="$methodIcons[$method] ?? 'shield'" :size="24" /></span>
                            <span class="choice__body">
                                <span class="choice__title">{{ $label }}</span>
                                @isset($methodHints[$method])<span class="choice__text">{{ $methodHints[$method] }}</span>@endisset
                            </span>
                            <span class="choice__tick" aria-hidden="true"><x-storefront::icon name="check" :size="16" /></span>
                        </label>
                    @empty
                        <div class="alert alert--warn" role="alert">{{ __('order::checkout.no_payment_method') }}</div>
                    @endforelse
                    @error('payment_method')<p class="field__error">{{ $message }}</p>@enderror
                </fieldset>
            </div>

            <aside class="summary summary--sticky rise" style="--i: 1" aria-labelledby="summary-heading">
                <h2 id="summary-heading" class="summary__title">{{ __('order::checkout.order_summary') }}</h2>
                <ul class="mini-lines mini-lines--img">
                    @foreach ($summary->lines as $line)
                        <li>
                            <img src="{{ $line->product->imageUrl('thumb') }}" alt="" width="56" height="56" loading="lazy" decoding="async">
                            <span>{{ $line->product->tr('name') }} <span class="muted">× {{ localized_number($line->quantity) }}</span>
                                @if ($line->issue)<span class="field__error">{{ $line->issue }}</span>@endif
                            </span>
                            <span>{{ money($line->lineTotal->toDecimal()) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="sum">
                    <div><dt>{{ __('order::checkout.subtotal') }}</dt><dd>{{ money($summary->subtotal->toDecimal()) }}</dd></div>
                    @if ($summary->discountTotal->isPositive())
                        <div><dt>{{ __('order::checkout.discount') }}</dt><dd class="sum__save">-{{ money($summary->discountTotal->toDecimal()) }}</dd></div>
                    @endif
                    <div><dt>{{ __('order::checkout.delivery_fee') }}</dt><dd id="delivery-fee" data-quote-fee>{{ money($summary->deliveryFee->toDecimal()) }}</dd></div>
                    <div class="sum__total"><dt>{{ __('order::checkout.total') }}</dt><dd id="payable" data-quote-payable>{{ money($summary->payable->toDecimal()) }}</dd></div>
                </dl>

                <button type="submit" class="btn btn--primary btn--lg btn--block btn--cta" data-submit @disabled($paymentMethods === [] || ! $summary->canCheckout())>
                    <span class="btn__label">{!! __('order::checkout.place_order', ['total' => '<span id="cta-total" data-quote-payable>'.e(money($summary->payable->toDecimal())).'</span>']) !!}</span>
                    <span class="spinner" aria-hidden="true"></span>
                </button>
                @unless ($summary->canCheckout())
                    <p class="field__error">{{ __('order::checkout.needs_attention') }} <a href="{{ route('shop.cart.index') }}">{{ __('order::checkout.update_cart') }}</a></p>
                @endunless
                <p class="summary__note"><x-storefront::icon name="shield" :size="16" /> {{ __('order::checkout.prices_checked') }}</p>
            </aside>
        </form>
    </div>
@endsection
