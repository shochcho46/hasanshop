{{--
    Courier panel for the admin order page (phase 08):  @include('courier::admin.partials.order-panel', ['order' => $order])
    The view composer in CourierServiceProvider adds $courierShipment, $courierProvider, $courierReady, $courierOutstanding.
--}}
@use('Modules\Courier\Enums\ShipmentStatus')
@use('Modules\Courier\Support\CourierStatus')
@use('Modules\Order\Enums\OrderStatus')
@php
    $shipment = $courierShipment;
    $courierErrors = ($errors ?? new \Illuminate\Support\ViewErrorBag)->getBag('courier');
    $orderBookable = in_array($order->status, [OrderStatus::Confirmed, OrderStatus::Shipped], true);
    $canSend = $order->status === OrderStatus::Confirmed && ($shipment === null);
    $canRetry = $shipment !== null && $shipment->status === ShipmentStatus::Failed && $orderBookable;
    $inProgress = $shipment?->isBookingInProgress() ?? false;
    $hasConsignment = $shipment?->status->hasConsignment() ?? false;
    $manualAllowed = $orderBookable && ! $inProgress && $shipment?->status !== ShipmentStatus::Booked;
    $panelId = 'courier-panel-'.$order->id;
@endphp

<div class="card shadow-sm courier-panel" style="border-radius:14px" id="{{ $panelId }}">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div class="card-title mb-0"><i class="bi bi-truck"></i> {{ __('courier::courier.panel.title', ['provider' => $courierProvider->label()]) }}</div>
        @if ($shipment)
            <x-admin.status-badge :status="$shipment->status" />
        @endif
    </div>
    <div class="card-body">
        @if ($shipment && $shipment->status === ShipmentStatus::Cancelled)
            <div class="alert alert-danger" role="alert">
                <strong>{{ __('courier::courier.panel.cancelled_title', ['provider' => $courierProvider->label()]) }}</strong>
                {!! __('courier::courier.panel.cancelled_body') !!}
            </div>
        @endif

        @if ($shipment && $shipment->courier_status === CourierStatus::EXCEPTIONAL)
            <div class="alert alert-danger small" role="alert"><i class="bi bi-exclamation-octagon"></i> {{ __('courier::accounts.panel.exceptional') }}</div>
        @endif

        @if ($courierErrors->any())
            <div class="alert alert-danger small mb-3">
                <ul class="mb-0 ps-3">
                    @foreach ($courierErrors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($shipment)
            <dl class="row small mb-3">
                @if ($shipment->account)
                    <dt class="col-5">{{ __('courier::accounts.panel.booked_with') }}</dt>
                    <dd class="col-7">{{ $shipment->account->name }}</dd>
                @endif
                <dt class="col-5">{{ __('courier::courier.panel.consignment') }}</dt>
                <dd class="col-7 font-monospace">{{ $shipment->consignment_id ?? '—' }}</dd>
                <dt class="col-5">{{ __('courier::courier.panel.tracking_code') }}</dt>
                <dd class="col-7">
                    @if ($url = $shipment->trackingUrl())
                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="font-monospace">{{ $shipment->tracking_code }} <i class="bi bi-box-arrow-up-right"></i></a>
                    @else
                        —
                    @endif
                </dd>
                <dt class="col-5">{{ __('courier::courier.panel.courier_status') }}</dt>
                <dd class="col-7">
                    @if ($shipment->courier_status)
                        <span class="badge rounded-pill text-bg-{{ CourierStatus::color($shipment->courier_status) }}">{{ $shipment->courierStatusLabel() }}</span>
                    @else
                        —
                    @endif
                </dd>
                <dt class="col-5">{{ __('courier::courier.panel.cod_amount') }}</dt>
                <dd class="col-7"><x-admin.money :amount="$shipment->cod_amount" /></dd>
                <dt class="col-5">{{ __('courier::courier.panel.booked') }}</dt>
                <dd class="col-7">{{ $shipment->booked_at ? localized_date($shipment->booked_at, 'd M Y, H:i') : '—' }}</dd>
                <dt class="col-5">{{ __('courier::courier.panel.last_checked') }}</dt>
                <dd class="col-7">{{ $shipment->last_synced_at ? bn_digits($shipment->last_synced_at->diffForHumans()) : '—' }}</dd>
                <dt class="col-5">{{ __('courier::courier.panel.attempts') }}</dt>
                <dd class="col-7">{{ localized_number($shipment->attempts) }}</dd>
            </dl>

            @if ($shipment->status === ShipmentStatus::Failed && $shipment->last_error)
                <div class="alert alert-warning small"><strong>{{ __('courier::courier.panel.last_error') }}</strong> {{ $shipment->last_error }}</div>
            @endif
        @else
            <p class="small text-body-secondary">{{ __('courier::courier.panel.not_sent') }}
                @unless ($order->status === OrderStatus::Confirmed)
                    {{ __('courier::courier.panel.send_once_confirmed') }}
                @endunless
            </p>
        @endif

        <div class="d-flex flex-wrap gap-2">
            @if ($inProgress)
                <button type="button" class="btn btn-primary" disabled><span class="spinner-border spinner-border-sm"></span> {{ __('courier::courier.panel.booking') }}</button>
            @elseif (! $courierReady && ! $hasConsignment)
                @can('courier.view')
                    <a href="{{ route('admin.courier.accounts.index') }}" class="btn btn-outline-secondary"><i class="bi bi-gear"></i> {{ __('courier::courier.panel.configure', ['provider' => $courierProvider->label()]) }}</a>
                @else
                    <span class="small text-body-secondary">{{ __('courier::courier.panel.not_configured', ['provider' => $courierProvider->label()]) }}</span>
                @endcan
            @else
                @can('courier.book')
                    @if ($canSend)
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#{{ $panelId }}-book">
                            <i class="bi bi-send"></i> {{ __('courier::courier.panel.send_to', ['provider' => $courierProvider->label()]) }}
                        </button>
                    @endif
                    @if ($canRetry)
                        <form action="{{ route('admin.courier.retry', $order) }}" method="post" class="d-inline" data-courier-submit>
                            @csrf
                            <button type="submit" class="btn btn-warning" data-busy-text="{{ __('courier::courier.panel.retrying') }}"><i class="bi bi-arrow-clockwise"></i> {{ __('courier::courier.panel.retry_booking') }}</button>
                        </form>
                        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#{{ $panelId }}-book">{{ __('courier::courier.panel.edit_resend') }}</button>
                    @endif
                @endcan
            @endif

            @if ($hasConsignment && $shipment->consignment_id)
                @can('courier.sync')
                    <form action="{{ route('admin.courier.refresh', $shipment) }}" method="post" class="d-inline" data-courier-submit>
                        @csrf
                        <button type="submit" class="btn btn-outline-primary" data-busy-text="{{ __('courier::courier.panel.checking') }}"><i class="bi bi-arrow-repeat"></i> {{ __('courier::courier.panel.refresh_status') }}</button>
                    </form>
                @endcan
            @endif

            @can('courier.view')
                @if ($courierCanFraudCheck && filled($order->customer_phone))
                    <a href="{{ route('admin.courier.fraud', ['phone' => $order->customer_phone]) }}" class="btn btn-outline-info" target="_blank" rel="noopener">
                        <i class="bi bi-shield-check"></i> {{ __('courier::accounts.fraud.check_customer') }}
                    </a>
                @endif
            @endcan

            @if ($shipment)
                @can('courier.view')
                    <button type="button" class="btn btn-outline-secondary" data-courier-response="{{ route('admin.courier.show', $shipment) }}"
                            data-bs-toggle="modal" data-bs-target="#courierResponseModal"><i class="bi bi-code-slash"></i> {{ __('courier::courier.panel.view_response') }}</button>
                @endcan
            @endif

            @if ($manualAllowed)
                @can('courier.book')
                    <button type="button" class="btn btn-link" data-bs-toggle="collapse" data-bs-target="#{{ $panelId }}-manual" aria-expanded="false">
                        {{ __('courier::courier.panel.enter_manually') }}
                    </button>
                @endcan
            @endif
        </div>

        @if ($manualAllowed)
            @can('courier.book')
                <div class="collapse mt-3 {{ old('consignment_id') !== null ? 'show' : '' }}" id="{{ $panelId }}-manual">
                    <form action="{{ route('admin.courier.manual', $order) }}" method="post" class="border rounded p-3" data-courier-submit>
                        @csrf
                        <p class="small text-body-secondary">{{ __('courier::courier.panel.manual_help', ['provider' => $courierProvider->label()]) }}</p>
                        @if ($courierAccounts->count() > 1)
                            <div class="mb-2">
                                <label class="form-label small" for="{{ $panelId }}-macc">{{ __('courier::accounts.panel.account') }}</label>
                                <select class="form-select form-select-sm" id="{{ $panelId }}-macc" name="courier_account_id">
                                    @foreach ($courierAccounts as $option)
                                        <option value="{{ $option->id }}" @selected((int) old('courier_account_id', $courierAccounts->firstWhere('is_default', true)?->id) === $option->id)>{{ $option->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label class="form-label small" for="{{ $panelId }}-cid">{{ __('courier::courier.panel.consignment_id') }}</label>
                                <input type="text" class="form-control form-control-sm @if ($courierErrors->has('consignment_id')) is-invalid @endif" id="{{ $panelId }}-cid" name="consignment_id" value="{{ old('consignment_id') }}" required maxlength="64">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small" for="{{ $panelId }}-tc">{{ __('courier::courier.panel.tracking_code') }}</label>
                                <input type="text" class="form-control form-control-sm @if ($courierErrors->has('tracking_code')) is-invalid @endif" id="{{ $panelId }}-tc" name="tracking_code" value="{{ old('tracking_code') }}" required maxlength="64">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small" for="{{ $panelId }}-cs">{{ __('courier::courier.panel.courier_status_optional') }}</label>
                                <select class="form-select form-select-sm" id="{{ $panelId }}-cs" name="courier_status">
                                    <option value="">—</option>
                                    @foreach (CourierStatus::options() as $value => $label)
                                        <option value="{{ $value }}" @selected(old('courier_status') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small" for="{{ $panelId }}-mn">{{ __('courier::courier.panel.note_optional') }}</label>
                                <input type="text" class="form-control form-control-sm" id="{{ $panelId }}-mn" name="note" value="{{ old('note') }}" maxlength="500">
                            </div>
                        </div>
                        @if ($order->status === OrderStatus::Confirmed)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="mark_shipped" value="1" id="{{ $panelId }}-mship">
                                <label class="form-check-label small" for="{{ $panelId }}-mship">{{ __('courier::courier.panel.mark_shipped') }}</label>
                            </div>
                        @endif
                        <button type="submit" class="btn btn-sm btn-secondary mt-2" data-busy-text="{{ __('courier::courier.panel.saving') }}">{{ __('courier::courier.panel.save_consignment') }}</button>
                    </form>
                </div>
            @endcan
        @endif

        @if ($shipment && $shipment->logs->isNotEmpty())
            <h6 class="mt-3 small text-uppercase text-body-secondary">{{ __('courier::courier.panel.recent_updates') }}</h6>
            <ul class="list-unstyled small mb-0">
                @foreach ($shipment->logs as $log)
                    <li class="border-bottom py-1">
                        <span class="text-body-secondary">{{ $log->created_at ? localized_date($log->created_at, 'd M, H:i') : '' }} · {{ $log->source->label() }}</span>
                        @if ($log->status) · <strong>{{ CourierStatus::label($log->status) }}</strong> @endif
                        @if ($log->message) · {{ $log->message }} @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

@if (($canSend || $canRetry) && $courierReady)
    @can('courier.book')
        @php($previous = (array) ($shipment?->request_payload['fields'] ?? []))
        <div class="modal fade" id="{{ $panelId }}-book" tabindex="-1" aria-labelledby="{{ $panelId }}-book-label" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('admin.courier.book', $order) }}" method="post" class="modal-content" style="border-radius:14px" data-courier-submit>
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="{{ $panelId }}-book-label">{{ __('courier::courier.panel.book_title', ['order' => $order->order_number, 'provider' => $courierProvider->label()]) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('courier::courier.panel.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        @if ($courierAccounts->count() > 1)
                            <div class="mb-2">
                                <label class="form-label small" for="{{ $panelId }}-acc">{{ __('courier::accounts.panel.account') }}</label>
                                <select class="form-select" id="{{ $panelId }}-acc" name="courier_account_id">
                                    @foreach ($courierAccounts as $option)
                                        <option value="{{ $option->id }}" @selected((int) old('courier_account_id', $shipment?->courier_account_id ?? $courierAccounts->firstWhere('is_default', true)?->id) === $option->id)>
                                            {{ $option->name }} ({{ $option->driverLabel() }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="mb-2">
                            <label class="form-label small" for="{{ $panelId }}-rn">{{ __('courier::courier.panel.recipient_name') }}</label>
                            <input type="text" class="form-control @if ($courierErrors->has('recipient_name')) is-invalid @endif" id="{{ $panelId }}-rn" name="recipient_name"
                                   value="{{ old('recipient_name', $previous['recipient_name'] ?? $order->customer_name) }}" required maxlength="100">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="{{ $panelId }}-rp">{{ __('courier::courier.panel.recipient_mobile') }}</label>
                            <input type="tel" class="form-control @if ($courierErrors->has('recipient_phone')) is-invalid @endif" id="{{ $panelId }}-rp" name="recipient_phone"
                                   value="{{ old('recipient_phone', $previous['recipient_phone'] ?? $order->customer_phone) }}" required maxlength="20">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="{{ $panelId }}-ra">{{ __('courier::courier.panel.recipient_address') }} <span class="text-body-secondary">{{ __('courier::courier.panel.max_chars') }}</span></label>
                            <textarea class="form-control @if ($courierErrors->has('recipient_address')) is-invalid @endif" id="{{ $panelId }}-ra" name="recipient_address" rows="3" required maxlength="250">{{ old('recipient_address', $previous['recipient_address'] ?? \Illuminate\Support\Str::limit($order->customer_address, 250, '')) }}</textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="{{ $panelId }}-cod">{{ __('courier::courier.panel.cod_amount') }}</label>
                            <div class="input-group">
                                <span class="input-group-text">{{ setting('general.currency_symbol', '৳') }}</span>
                                <input type="number" class="form-control @if ($courierErrors->has('cod_amount')) is-invalid @endif" id="{{ $panelId }}-cod" name="cod_amount" min="0" step="0.01"
                                       value="{{ old('cod_amount', $shipment?->cod_amount ?? $courierOutstanding) }}" required>
                            </div>
                            <div class="form-text">{{ __('courier::courier.panel.outstanding_hint', ['amount' => money($courierOutstanding)]) }}</div>
                        </div>
                        @if ($order->customer_note)
                            <div class="small mb-2"><span class="text-body-secondary">{{ __('courier::courier.panel.customer_instructions') }}</span> {{ $order->customer_note }}</div>
                        @endif
                        <div class="mb-2">
                            <label class="form-label small" for="{{ $panelId }}-note">{{ __('courier::courier.panel.extra_note') }}</label>
                            <input type="text" class="form-control" id="{{ $panelId }}-note" name="note" value="{{ old('note', $previous['admin_note'] ?? '') }}" maxlength="300">
                        </div>
                        @if ($order->status === OrderStatus::Confirmed)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="mark_shipped" value="1" id="{{ $panelId }}-ship" @checked(old('mark_shipped'))>
                                <label class="form-check-label" for="{{ $panelId }}-ship">{{ __('courier::courier.panel.mark_shipped_after') }}</label>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('courier::courier.panel.close') }}</button>
                        <button type="submit" class="btn btn-primary" data-busy-text="{{ __('courier::courier.panel.sending') }}"><i class="bi bi-send"></i> {{ __('courier::courier.panel.send_to', ['provider' => $courierProvider->label()]) }}</button>
                    </div>
                </form>
            </div>
        </div>
        @if ($courierErrors->hasAny(['recipient_name', 'recipient_phone', 'recipient_address', 'cod_amount', 'note']))
            @push('custome-js')
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        var el = document.getElementById(@json($panelId.'-book'));
                        if (el && window.bootstrap) { window.bootstrap.Modal.getOrCreateInstance(el).show(); }
                    });
                </script>
            @endpush
        @endif
    @endcan
@endif

@include('courier::admin.partials.response-modal')
