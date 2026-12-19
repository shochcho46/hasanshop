@extends('layouts.app')

@section('content')
@php($title = __('courier::accounts.payouts.detail_title', ['id' => $id]))
<x-admin.page-header :title="$title"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.payouts.title') => route('admin.courier.payouts.index', $query), $title => null]" />

<div class="app-content">
    <div class="container-fluid">
        @if ($reply->ok)
            <div class="card shadow-sm mb-4" style="border-radius:14px">
                <div class="card-header"><div class="card-title">{{ __('courier::accounts.payouts.matched') }}</div></div>
                <div class="card-body p-0">
                    @if ($matched->isEmpty())
                        <p class="small text-body-secondary m-3">{{ __('courier::accounts.payouts.matched_none') }}</p>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('courier::accounts.bulk.order') }}</th>
                                        <th>{{ __('courier::accounts.bulk.customer') }}</th>
                                        <th>{{ __('courier::accounts.returns.consignment_id') }}</th>
                                        <th class="text-end">{{ __('courier::accounts.bulk.cod') }}</th>
                                        <th>{{ __('courier::accounts.payouts.payment_status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($matched as $shipment)
                                        <tr>
                                            <td>
                                                @if ($shipment->order && Route::has('admin.orders.show'))
                                                    <a href="{{ route('admin.orders.show', $shipment->order) }}">{{ $shipment->order->order_number }}</a>
                                                @else
                                                    {{ $shipment->invoice }}
                                                @endif
                                            </td>
                                            <td>{{ $shipment->order?->customer_name }}</td>
                                            <td class="font-monospace">{{ $shipment->consignment_id }}</td>
                                            <td class="text-end"><x-admin.money :amount="$shipment->cod_amount" /></td>
                                            <td>
                                                @if ($shipment->order?->payment_status)
                                                    <x-admin.status-badge :status="$shipment->order->payment_status" />
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">@include('courier::admin.partials.reply', ['reply' => $reply])</div>
        </div>
    </div>
</div>
@endsection
