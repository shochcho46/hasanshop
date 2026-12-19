{{-- @param \Modules\Order\Models\Order $order --}}
<dl class="sum totals">
    <div><dt>{{ __('order::order.subtotal') }}</dt><dd>{{ money($order->subtotal) }}</dd></div>
    @if (\App\Support\Money::of($order->discount_total)->isPositive())
        <div><dt>{{ __('order::order.discount') }}</dt><dd class="sum__save">-{{ money($order->discount_total) }}</dd></div>
    @endif
    <div><dt>{{ __('order::order.delivery_fee') }}</dt><dd>{{ money($order->delivery_fee) }}</dd></div>
    <div class="sum__total payable"><dt>{{ __('order::order.total') }}</dt><dd>{{ money($order->grand_total) }}</dd></div>
</dl>
