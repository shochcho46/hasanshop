@php($dl = $delivery)
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'delivery_income', 'title' => __('report::reports.metrics.delivery_income'), 'value' => $dl['delivery_income'], 'definition' => $definitions['delivery_income'], 'hint' => __('report::reports.hints.deliveries', ['count' => localized_number($dl['delivered_orders'])])])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'delivery_expense', 'title' => __('report::reports.metrics.delivery_expense'), 'value' => $dl['delivery_expense'], 'definition' => $definitions['delivery_expense']])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'delivery_net', 'title' => __('report::reports.metrics.delivery_net'), 'value' => $dl['net'], 'definition' => __('report::reports.definitions.delivery_net')])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'delivery_avg', 'title' => __('report::reports.metrics.delivery_avg'), 'value' => $dl['average_expense_per_delivery'] ?? '—', 'hint' => $dl['average_income_per_delivery'] ? __('report::reports.hints.average_charged', ['amount' => money($dl['average_income_per_delivery'])]) : null])</div>
</div>

<div class="card shadow-sm" style="border-radius:14px">
    <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.tab.delivery_categories') }}</div>
    <div class="card-body p-0">
        @if (empty($dl['by_category']))
            <x-admin.empty-state :title="__('report::reports.empty.no_delivery_category')" icon="bi bi-truck"
                :message="__('report::reports.empty.no_delivery_category_message')" />
        @else
            <table class="table table-sm mb-0 align-middle">
                <thead class="table-light"><tr><th>{{ __('report::reports.table.category') }}</th><th class="text-end">{{ __('report::reports.table.expenses') }}</th><th class="text-end">{{ __('report::reports.table.amount') }}</th></tr></thead>
                <tbody>
                    @foreach ($dl['by_category'] as $row)
                        <tr><td>{{ $row['name'] }}</td><td class="text-end">{{ localized_number($row['count']) }}</td><td class="text-end fw-semibold">{{ money($row['amount']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
    <div class="card-footer bg-transparent small text-body-secondary">
        {{ __('report::reports.tab.delivery_footer') }}
    </div>
</div>
