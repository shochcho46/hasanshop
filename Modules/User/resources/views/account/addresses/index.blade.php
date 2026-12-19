@extends('user::layouts.account')

@section('title', __('user::account.addresses.title'))
@section('acc_lead')
    <span>{{ __('user::account.addresses.lead') }}</span>
@endsection

@section('account')
    <div class="acc-toolbar">
        <a href="{{ route('account.addresses.create') }}" class="btn btn--primary" data-magnetic><x-storefront::icon name="plus" :size="18" /> {{ __('user::account.addresses.add') }}</a>
    </div>

    @if ($addresses->isEmpty())
        <div class="acc-card">
            <x-storefront::empty-state :title="__('user::account.addresses.empty_title')" icon="pin" class="acc-empty">
                <p>{{ __('user::account.addresses.empty_text') }}</p>
            </x-storefront::empty-state>
        </div>
    @else
        <div class="addr-grid" data-enter="children">
            @foreach ($addresses as $address)
                @include('user::account.partials.address-card', ['address' => $address, 'actions' => true])
            @endforeach
        </div>
    @endif
@endsection
