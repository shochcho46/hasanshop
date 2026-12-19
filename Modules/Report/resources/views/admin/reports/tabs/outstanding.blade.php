@php($o = $outstanding)
<div class="alert alert-info small">
    {{ __('report::reports.tab.outstanding_note') }}
</div>
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-4">@include('report::admin.reports.partials.metric', ['key' => 'outstanding_total', 'title' => __('report::reports.metrics.outstanding_total'), 'value' => $o['total'], 'hint' => __('report::reports.hints.orders', ['count' => localized_number($o['count'])])])</div>
    <div class="col-sm-6 col-xl-4">@include('report::admin.reports.partials.metric', ['key' => 'outstanding_cod_all', 'title' => __('report::reports.metrics.outstanding_cod_all'), 'value' => $o['cod_total'], 'definition' => __('report::reports.definitions.outstanding_cod_all')])</div>
</div>

<div class="card shadow-sm" style="border-radius:14px">
    <div class="card-body">
        @if (empty($o['rows']))
            <x-admin.empty-state :title="__('report::reports.empty.nothing_outstanding')" icon="bi bi-check2-circle" :message="__('report::reports.empty.all_paid')" />
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 table-report">
                    <thead class="table-light">
                        <tr><th>{{ __('report::reports.table.order') }}</th><th>{{ __('report::reports.table.delivered') }}</th><th>{{ __('report::reports.table.customer') }}</th><th>{{ __('report::reports.table.method') }}</th><th>{{ __('report::reports.table.payment') }}</th><th class="text-end">{{ __('report::reports.total') }}</th><th class="text-end">{{ __('report::reports.table.paid') }}</th><th class="text-end">{{ __('report::reports.table.outstanding') }}</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($o['rows'] as $row)
                            <tr>
                                <td>
                                    @can('orders.view')
                                        <a href="{{ route('admin.orders.show', $row['order_id']) }}" class="fw-medium">{{ $row['order_number'] }}</a>
                                    @else
                                        <span class="fw-medium">{{ $row['order_number'] }}</span>
                                    @endcan
                                </td>
                                <td class="small text-nowrap">{{ $row['delivered_at'] ? localized_date($row['delivered_at']) : '—' }}</td>
                                <td>{{ $row['customer_name'] }}<div class="small text-body-secondary">{{ $row['customer_phone'] }}</div></td>
                                <td class="small">{{ \Modules\Order\Enums\PaymentMethod::labelFor($row['payment_method']) }}</td>
                                <td><x-admin.status-badge :status="\Modules\Order\Enums\PaymentStatus::tryFrom($row['payment_status']) ?? $row['payment_status']" /></td>
                                <td class="text-end">{{ money($row['grand_total']) }}</td>
                                <td class="text-end">{{ money($row['paid_amount']) }}</td>
                                <td class="text-end fw-semibold text-danger">{{ money($row['outstanding']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($o['count'] > count($o['rows']))
                <div class="small text-body-secondary mt-2">{{ __('report::reports.tab.outstanding_more', ['shown' => localized_number(count($o['rows'])), 'total' => localized_number($o['count'])]) }}</div>
            @endif
        @endif
    </div>
</div>
