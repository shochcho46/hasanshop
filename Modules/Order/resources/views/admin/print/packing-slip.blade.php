@extends('order::admin.print.layout')

@section('title', __('order::admin.packing_slip_title', ['number' => $order->order_number]))

@section('styles')
    .order-no { font-size: 34px; font-weight: 800; letter-spacing: .02em; margin: 4px 0; }
    .ship-to { font-size: 16px; border: 2px solid #111827; border-radius: 10px; padding: 12px 14px; }
    .check { width: 18px; height: 18px; border: 1.5px solid #111827; display: inline-block; border-radius: 3px; }
@endsection

@section('doc-title')
    <h1>{{ __('order::admin.packing_slip') }}</h1>
    <div class="order-no">{{ $order->order_number }}</div>
    <div class="muted">{{ localized_date($order->created_at) }}</div>
@endsection

@section('body')
    <div class="grid">
        <div class="ship-to">
            <h2>{{ __('order::admin.ship_to') }}</h2>
            <div><strong>{{ $order->customer_name }}</strong></div>
            <div>{{ $order->customer_phone }}</div>
            <div style="white-space:pre-line">{{ $order->customer_address }}</div>
            @if ($order->zoneLabel())<div>{{ $order->zoneLabel() }}</div>@endif
        </div>
        <div>
            <h2>{{ __('order::admin.order') }}</h2>
            <div>{{ __('order::admin.payment_value', ['method' => $order->paymentMethodLabel()]) }}</div>
            <div>{{ __('order::admin.items_value', ['count' => localized_number($order->items->sum('quantity'))]) }}</div>
            @if ($order->customer_note)<div style="margin-top:6px"><strong>{{ __('order::admin.customer_note') }}</strong> {{ $order->customer_note }}</div>@endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:32px">#</th>
                <th>{{ __('order::admin.item') }}</th>
                <th>{{ __('order::admin.sku_col') }}</th>
                <th class="c">{{ __('order::admin.qty') }}</th>
                <th class="c" style="width:60px">{{ __('order::admin.packed') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $i => $item)
                <tr>
                    <td>{{ localized_number($i + 1) }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->sku ?? '—' }}</td>
                    <td class="c"><strong>{{ localized_number($item->quantity) }}</strong></td>
                    <td class="c"><span class="check"></span></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="foot muted">{{ __('order::admin.packed_by') }} ____________________ &nbsp;&nbsp; {{ __('order::admin.checked_by') }} ____________________</div>
@endsection
