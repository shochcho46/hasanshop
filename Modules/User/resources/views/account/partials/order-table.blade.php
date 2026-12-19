{{-- Compact list of orders (overview). @param iterable $orders (Modules\Order\Models\Order) --}}
<ul class="olist" data-enter="children">
    @foreach ($orders as $order)
        <li class="olist__row">
            <a class="olist__link" href="{{ route('account.orders.show', $order->order_number) }}">
                <span class="olist__icon" aria-hidden="true"><x-storefront::icon name="package" :size="18" /></span>
                <span class="olist__main">
                    <strong>{{ $order->order_number }}</strong>
                    <small>{{ localized_date($order->created_at) }}</small>
                </span>
                @if ($order->status instanceof \Modules\Order\Enums\OrderStatus)
                    @include('user::account.partials.status-pill', ['status' => $order->status, 'label' => null])
                @else
                    @include('user::account.partials.status-pill', ['status' => (string) $order->status, 'label' => null])
                @endif
                <span class="olist__total">{{ money($order->grand_total) }}</span>
                <x-storefront::icon name="arrow-right" :size="16" class="olist__go" />
            </a>
        </li>
    @endforeach
</ul>
