{{-- @param \Modules\Order\Models\Order $order --}}
<article class="acc-card ocard">
    <header class="ocard__head">
        <div>
            <a href="{{ route('account.orders.show', $order->order_number) }}" class="ocard__no">{{ $order->order_number }}</a>
            <p class="ocard__when">{{ __('user::account.orders.placed', ['date' => localized_date($order->created_at, 'd M Y, h:i A')]) }}</p>
        </div>
        <div class="ocard__meta">
            @include('user::account.partials.status-pill', ['status' => $order->status, 'label' => null])
            <strong class="ocard__total">{{ money($order->grand_total) }}</strong>
        </div>
    </header>
    @include('user::account.partials.status-timeline', ['order' => $order])
    <footer class="ocard__foot">
        <a href="{{ route('account.orders.show', $order->order_number) }}" class="btn btn--ghost btn--sm">{{ __('user::account.orders.view_details') }} <x-storefront::icon name="arrow-right" :size="16" /></a>
    </footer>
</article>
