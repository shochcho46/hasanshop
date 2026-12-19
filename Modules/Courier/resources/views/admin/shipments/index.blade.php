@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::courier.index.title')" :subtitle="__('courier::courier.index.subtitle')" :breadcrumbs="[__('courier::courier.courier') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @unless ($ready)
            <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
                <i class="bi bi-exclamation-triangle"></i>
                <span>{{ __('courier::courier.index.not_ready', ['provider' => $provider->label()]) }}</span>
                @can('courier.view')
                    <a href="{{ route('admin.courier.accounts.index') }}" class="alert-link">{{ __('courier::courier.index.configure', ['provider' => $provider->label()]) }}</a>
                @endcan
            </div>
        @endunless

        <div class="row g-3 mb-3">
            @foreach (['booked' => ['bi bi-truck', 'primary'], 'manual' => ['bi bi-pencil-square', 'info'], 'failed' => ['bi bi-x-octagon', 'danger'], 'cancelled' => ['bi bi-slash-circle', 'secondary']] as $key => [$icon, $variant])
                <div class="col-6 col-lg-3">
                    <x-admin.stat-card :title="$statusOptions[$key]" :value="localized_number((int) ($counts[$key] ?? 0))" :icon="$icon" :variant="$variant"
                                       :href="route('admin.courier.index', ['status' => $key])" />
                </div>
            @endforeach
        </div>

        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <x-admin.filter-bar :action="route('admin.courier.index')" :reset-url="route('admin.courier.index')">
                    <div class="col-md-3">
                        <label class="form-label small" for="q">{{ __('courier::courier.index.search') }}</label>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('courier::courier.index.search_placeholder') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="status">{{ __('courier::courier.index.booking_status') }}</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">{{ __('courier::courier.index.any') }}</option>
                            @foreach ($statusOptions as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="courier_status">{{ __('courier::courier.index.courier_status') }}</label>
                        <select id="courier_status" name="courier_status" class="form-select">
                            <option value="">{{ __('courier::courier.index.any') }}</option>
                            @foreach ($courierStatuses as $value)
                                <option value="{{ $value }}" @selected(($filters['courier_status'] ?? '') === $value)>{{ \Modules\Courier\Support\CourierStatus::label($value) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small" for="from">{{ __('courier::courier.index.from') }}</label>
                        <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label small" for="to">{{ __('courier::courier.index.to') }}</label>
                        <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
                    </div>
                </x-admin.filter-bar>

                @if ($shipments->isEmpty())
                    <x-admin.empty-state :title="__('courier::courier.index.empty_title')" icon="bi bi-truck"
                                         :message="__('courier::courier.index.empty_message', ['provider' => $provider->label()])" />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light" style="position:sticky;top:0">
                                <tr>
                                    <th>{{ __('courier::courier.index.col_order') }}</th>
                                    <th>{{ __('courier::courier.index.col_consignment') }}</th>
                                    <th>{{ __('courier::courier.index.col_tracking') }}</th>
                                    <th>{{ __('courier::courier.index.col_booking') }}</th>
                                    <th>{{ __('courier::courier.index.col_courier_status') }}</th>
                                    <th class="text-end">{{ __('courier::courier.index.col_cod') }}</th>
                                    <th class="text-center">{{ __('courier::courier.index.col_attempts') }}</th>
                                    <th>{{ __('courier::courier.index.col_booked') }}</th>
                                    <th>{{ __('courier::courier.index.col_last_sync') }}</th>
                                    <th class="text-end">{{ __('courier::courier.index.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($shipments as $shipment)
                                    <tr>
                                        <td>
                                            @if ($shipment->order && Route::has('admin.orders.show'))
                                                <a href="{{ route('admin.orders.show', $shipment->order) }}" class="fw-semibold">{{ $shipment->invoice }}</a>
                                            @else
                                                <span class="fw-semibold">{{ $shipment->invoice }}</span>
                                            @endif
                                            <div class="small text-body-secondary">{{ $shipment->order?->customer_name }}</div>
                                        </td>
                                        <td class="font-monospace small">{{ $shipment->consignment_id ?? '—' }}</td>
                                        <td class="small">
                                            @if ($url = $shipment->trackingUrl())
                                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="font-monospace">{{ $shipment->tracking_code }} <i class="bi bi-box-arrow-up-right"></i></a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            <x-admin.status-badge :status="$shipment->status" />
                                            @if ($shipment->status === \Modules\Courier\Enums\ShipmentStatus::Failed && $shipment->last_error)
                                                <div class="small text-danger text-truncate" style="max-width:220px" title="{{ $shipment->last_error }}">{{ $shipment->last_error }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($shipment->courier_status)
                                                <span class="badge rounded-pill text-bg-{{ \Modules\Courier\Support\CourierStatus::color($shipment->courier_status) }}">{{ $shipment->courierStatusLabel() }}</span>
                                            @else
                                                <span class="text-body-secondary">—</span>
                                            @endif
                                        </td>
                                        <td class="text-end"><x-admin.money :amount="$shipment->cod_amount" /></td>
                                        <td class="text-center">{{ localized_number($shipment->attempts) }}</td>
                                        <td class="small text-nowrap">{{ $shipment->booked_at ? localized_date($shipment->booked_at, 'd M Y, H:i') : '—' }}</td>
                                        <td class="small text-nowrap">{{ $shipment->last_synced_at ? bn_digits($shipment->last_synced_at->diffForHumans()) : '—' }}</td>
                                        <td class="text-end text-nowrap">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-courier-response="{{ route('admin.courier.show', $shipment) }}"
                                                    data-bs-toggle="modal" data-bs-target="#courierResponseModal" title="{{ __('courier::courier.index.view_response_title') }}">
                                                <i class="bi bi-code-slash"></i><span class="visually-hidden">{{ __('courier::courier.index.view_response') }}</span>
                                            </button>
                                            @can('courier.sync')
                                                @if ($shipment->status->hasConsignment() && $shipment->consignment_id)
                                                    <form action="{{ route('admin.courier.refresh', $shipment) }}" method="post" class="d-inline" data-courier-submit>
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-primary" title="{{ __('courier::courier.index.refresh_status') }}"><i class="bi bi-arrow-repeat"></i><span class="visually-hidden">{{ __('courier::courier.index.refresh_status') }}</span></button>
                                                    </form>
                                                @endif
                                            @endcan
                                            @can('courier.book')
                                                @if ($shipment->status === \Modules\Courier\Enums\ShipmentStatus::Failed && $shipment->order)
                                                    <form action="{{ route('admin.courier.retry', $shipment->order) }}" method="post" class="d-inline" data-courier-submit>
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('courier::courier.index.retry_booking') }}"><i class="bi bi-arrow-clockwise"></i> {{ __('courier::courier.index.retry') }}</button>
                                                    </form>
                                                @endif
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $shipments->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@include('courier::admin.partials.response-modal')
@endsection
