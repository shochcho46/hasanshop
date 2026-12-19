{{-- @param \Modules\Order\Models\Order $order (items loaded) --}}
<table class="items">
    <thead>
        <tr><th scope="col">{{ __('order::order.item') }}</th><th scope="col" class="num">{{ __('order::order.qty') }}</th><th scope="col" class="num">{{ __('order::order.price') }}</th><th scope="col" class="num">{{ __('order::order.total') }}</th></tr>
    </thead>
    <tbody>
        @foreach ($order->items as $item)
            <tr>
                <td>{{ $item->product_name }}@if ($item->sku)<div class="muted">{{ __('order::order.sku', ['sku' => $item->sku]) }}</div>@endif</td>
                <td class="num">{{ localized_number($item->quantity) }}</td>
                <td class="num">{{ money($item->unit_price) }}</td>
                <td class="num">{{ money($item->line_total) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
