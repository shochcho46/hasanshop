@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.fraud.title')" :subtitle="__('courier::accounts.fraud.subtitle')"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.fraud.title') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.fraud'])

        <div class="card shadow-sm mb-4" style="border-radius:14px">
            <div class="card-body">
                <form method="get" action="{{ route('admin.courier.fraud') }}" class="row g-2 align-items-end">
                    @unless ($account->isLegacy())
                        <input type="hidden" name="account" value="{{ $account->id }}">
                    @endunless
                    <div class="col-md-4">
                        <label class="form-label" for="phone">{{ __('courier::accounts.fraud.phone') }}</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone', request('phone')) }}" class="form-control @error('phone') is-invalid @enderror" maxlength="20" placeholder="01XXXXXXXXX" required>
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> {{ __('courier::accounts.fraud.check') }}</button>
                    </div>
                </form>
            </div>
        </div>

        @if ($reply)
            @php
                $payload = $reply->ok ? $reply->payload() : [];
                $numbers = array_filter($payload, fn ($v, $k) => is_string($k) && is_numeric($v), ARRAY_FILTER_USE_BOTH);
                $total = $payload['total_parcels'] ?? $payload['total_parcel'] ?? null;
                $delivered = $payload['total_delivered'] ?? $payload['delivered'] ?? null;
                $rate = is_numeric($total) && is_numeric($delivered) && (float) $total > 0 ? (int) round(((float) $delivered / (float) $total) * 100) : null;
            @endphp
            <div class="card shadow-sm" style="border-radius:14px">
                <div class="card-header"><div class="card-title">{{ $phone }}</div></div>
                <div class="card-body">
                    @if ($reply->ok && $numbers !== [])
                        <div class="row g-3 mb-3">
                            @if ($rate !== null)
                                <div class="col-sm-6 col-xl-3">
                                    <x-admin.stat-card :title="__('courier::accounts.fraud.success_rate')" :value="localized_number($rate).'%'" icon="bi bi-speedometer"
                                        :variant="$rate >= 80 ? 'success' : ($rate >= 50 ? 'warning' : 'danger')" />
                                </div>
                            @endif
                            @foreach (array_slice($numbers, 0, 7, true) as $key => $number)
                                <div class="col-sm-6 col-xl-3">
                                    <x-admin.stat-card :title="\Illuminate\Support\Str::headline($key)" :value="localized_number($number)" icon="bi bi-box-seam" variant="secondary" />
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @include('courier::admin.partials.reply', ['reply' => $reply])
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
