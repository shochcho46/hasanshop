@extends('user::layouts.account')

@section('title', __('user::account.orders.title'))

@section('account')
    @if ($canClaim && $claimableCount > 0)
        <div class="acc-alert acc-alert--info acc-alert--action" role="status" data-enter>
            <span class="acc-alert__icon" aria-hidden="true"><x-storefront::icon name="link" :size="18" /></span>
            <span>{{ trans_choice('user::account.orders.claimable', $claimableCount, ['count' => localized_number($claimableCount)]) }}</span>
            <form method="POST" action="{{ route('account.orders.claim') }}" data-submit-lock>
                @csrf
                <button type="submit" class="btn btn--primary btn--sm">{{ __('user::account.orders.link_orders') }}</button>
            </form>
        </div>
    @elseif (! $canClaim)
        <p class="acc-note">{!! __('user::account.orders.guest_note', ['link' => '<a href="'.e(route('account.phone.show')).'">'.e(__('user::account.orders.verify_link')).'</a>']) !!}</p>
    @endif

    @if ($orders->isEmpty())
        <div class="acc-card">@include('user::account.partials.no-orders')</div>
    @else
        <div class="ocards" data-enter="children">
            @foreach ($orders as $order)
                @include('user::account.partials.order-card', ['order' => $order])
            @endforeach
        </div>
        {{ $orders->links('storefront::partials.pagination') }}
    @endif
@endsection
