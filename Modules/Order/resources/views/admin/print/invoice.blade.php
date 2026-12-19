@extends('order::admin.print.layout')

@section('title', __('order::admin.invoice_title', ['number' => $order->order_number]))

@section('doc-title')
    <h1>{{ __('order::admin.invoice') }}</h1>
    <div><strong>{{ $order->order_number }}</strong></div>
    <div class="muted">{{ __('order::admin.date_value', ['date' => localized_date($order->created_at)]) }}</div>
    <div style="margin-top:6px"><span class="badge">{{ $order->payment_status->label() }}</span></div>
@endsection

@section('body')
    <div class="grid">
        <div>
            <h2>{{ __('order::admin.bill_to') }}</h2>
            <div><strong>{{ $order->customer_name }}</strong></div>
            <div>{{ $order->customer_phone }}</div>
            <div style="white-space:pre-line">{{ $order->customer_address }}</div>
            @if ($order->zoneLabel())<div class="muted">{{ $order->zoneLabel() }}</div>@endif
        </div>
        <div>
            <h2>{{ __('order::admin.order') }}</h2>
            <div>{{ __('order::admin.status_value', ['status' => $order->status->label()]) }}</div>
            <div>{{ __('order::admin.payment_method_value', ['method' => $order->paymentMethodLabel()]) }}</div>
            <div>{{ __('order::admin.payment_status_value', ['status' => $order->payment_status->label()]) }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:32px">#</th>
                <th>{{ __('order::admin.item') }}</th>
                <th class="r">{{ __('order::admin.unit_price') }}</th>
                <th class="c">{{ __('order::admin.qty') }}</th>
                <th class="r">{{ __('order::admin.discount') }}</th>
                <th class="r">{{ __('order::admin.total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $i => $item)
                <tr>
                    <td>{{ localized_number($i + 1) }}</td>
                    <td>{{ $item->product_name }}@if ($item->sku)<div class="muted">{{ __('order::admin.sku', ['sku' => $item->sku]) }}</div>@endif</td>
                    <td class="r">{{ money($item->unit_price) }}</td>
                    <td class="c">{{ localized_number($item->quantity) }}</td>
                    <td class="r">{{ \App\Support\Money::of((string) $item->line_discount)->isZero() ? '—' : '−'.money($item->line_discount) }}</td>
                    <td class="r">{{ money($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>{{ __('order::admin.subtotal') }}</td><td class="r">{{ money($order->subtotal) }}</td></tr>
        <tr><td>{{ __('order::admin.discount') }}</td><td class="r">{{ \App\Support\Money::of((string) $order->discount_total)->isZero() ? money(0) : '−'.money($order->discount_total) }}</td></tr>
        <tr><td>{{ __('order::admin.delivery_fee') }}</td><td class="r">{{ money($order->delivery_fee) }}</td></tr>
        <tr class="grand"><td>{{ __('order::admin.grand_total') }}</td><td class="r">{{ money($order->grand_total) }}</td></tr>
        <tr><td>{{ __('order::admin.paid') }}</td><td class="r">{{ money($order->paid_amount) }}</td></tr>
        <tr><td><strong>{{ __('order::admin.amount_due') }}</strong></td><td class="r"><strong>{{ money(\App\Support\Money::of((string) $order->grand_total)->subtract((string) $order->paid_amount)->max(\App\Support\Money::zero())->toDecimal()) }}</strong></td></tr>
    </table>

    <div class="foot">
        <div>{{ __('order::admin.track_this_order', ['url' => $order->trackingUrl()]) }}</div>
        <div class="muted">{{ __('order::admin.thanks', ['store' => $store['name'] ?? config('app.name')]) }}</div>
    </div>
@endsection
