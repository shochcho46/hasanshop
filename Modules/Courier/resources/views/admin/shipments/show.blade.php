@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::courier.show.title', ['order' => $data['order_number'] ?? $shipment->invoice])"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), ($data['order_number'] ?? $shipment->invoice) => null]" />

<div class="app-content">
    <div class="container-fluid">
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <p class="mb-3">
                    <x-admin.status-badge :status="$shipment->status" />
                    <span class="ms-2">{{ __('courier::courier.show.courier_status') }} <strong>{{ $data['courier_status'] }}</strong></span>
                    <a href="{{ route('admin.courier.index') }}" class="ms-3">{{ __('courier::courier.show.back') }}</a>
                </p>
                @if ($shipment->account)
                    <p class="small mb-2">{{ __('courier::accounts.panel.booked_with') }} <strong>{{ $shipment->account->name }}</strong></p>
                @endif
                @if ($shipment->consignment_id || $shipment->status->hasConsignment())
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <a href="{{ route('admin.courier.tracking', $shipment) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-signpost-split"></i> {{ __('courier::accounts.tracking.history') }}</a>
                        @if ($shipment->consignment_id)
                            <a href="{{ route('admin.courier.return-status', $shipment) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-return-left"></i> {{ __('courier::accounts.tracking.return_status') }}</a>
                        @endif
                        @can('courier.book')
                            <a href="{{ route('admin.courier.returns.create', array_filter(['consignment_id' => $shipment->consignment_id, 'account' => $shipment->courier_account_id])) }}" class="btn btn-sm btn-outline-warning"><i class="bi bi-reply"></i> {{ __('courier::accounts.tracking.request_return') }}</a>
                        @endcan
                    </div>
                @endif
                <p class="small text-body-secondary">{{ __('courier::courier.show.redacted') }}</p>
                <h6>{{ __('courier::courier.show.request') }}</h6>
                <pre class="bg-body-tertiary p-2 rounded small">{{ $data['request'] ? json_encode($data['request'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : __('courier::courier.show.nothing_stored') }}</pre>
                <h6>{{ __('courier::courier.show.response') }}</h6>
                <pre class="bg-body-tertiary p-2 rounded small">{{ $data['response'] ? json_encode($data['response'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : __('courier::courier.show.nothing_stored') }}</pre>
                <h6>{{ __('courier::courier.show.history') }}</h6>
                <ul class="list-unstyled small mb-0">
                    @forelse ($data['logs'] as $log)
                        <li class="border-bottom py-1">{{ bn_digits($log['at']) }} · {{ $log['source'] }} @if ($log['status']) · {{ \Modules\Courier\Support\CourierStatus::label($log['status']) }} @endif · {{ $log['message'] }}</li>
                    @empty
                        <li>{{ __('courier::courier.show.no_history') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
