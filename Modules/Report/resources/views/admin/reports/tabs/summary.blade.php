@php($s = $summary)
@php($d = $definitions)

<h6 class="text-uppercase text-body-secondary small fw-semibold mb-2">{{ __('report::reports.summary.money') }}</h6>
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'total_sales', 'title' => __('report::reports.metrics.total_sales'), 'value' => $s['total_sales'], 'definition' => $d['total_sales'], 'hint' => __('report::reports.hints.orders_excl_cancelled', ['count' => localized_number($s['orders']['total'] - $s['orders']['cancelled'])])])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'collected', 'title' => __('report::reports.metrics.collected'), 'value' => $s['collected'], 'definition' => $d['collected'], 'hint' => $s['refunded'] !== '0.00' ? __('report::reports.hints.refunded_in_period', ['amount' => money($s['refunded'])]) : null])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'outstanding_cod', 'title' => __('report::reports.metrics.outstanding_cod'), 'value' => $s['outstanding_cod'], 'definition' => $d['outstanding_cod'], 'hint' => __('report::reports.hints.outstanding_orders', ['count' => localized_number($s['outstanding_cod_orders'])])])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'total_discounts', 'title' => __('report::reports.metrics.total_discounts'), 'value' => $s['total_discounts'], 'definition' => $d['total_discounts']])</div>
</div>

<h6 class="text-uppercase text-body-secondary small fw-semibold mb-2">{{ __('report::reports.summary.profit_loss') }}</h6>
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'product_revenue', 'title' => __('report::reports.metrics.product_revenue'), 'value' => $s['product_revenue'], 'definition' => $d['product_revenue']])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'product_cost', 'title' => __('report::reports.metrics.product_cost'), 'value' => $s['product_cost'], 'definition' => $d['product_cost']])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'gross_profit', 'title' => __('report::reports.metrics.gross_profit'), 'value' => $s['gross_profit'], 'definition' => $d['gross_profit'], 'hint' => __('report::reports.hints.margin', ['percent' => localized_number($s['gross_margin_percent'])])])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'net_profit', 'title' => __('report::reports.metrics.net_profit'), 'value' => $s['net_profit'], 'definition' => $d['net_profit']])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'delivery_income', 'title' => __('report::reports.metrics.delivery_income'), 'value' => $s['delivery_income'], 'definition' => $d['delivery_income']])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'delivery_expense', 'title' => __('report::reports.metrics.delivery_expense'), 'value' => $s['delivery_expense'], 'definition' => $d['delivery_expense']])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'other_expenses', 'title' => __('report::reports.metrics.other_expenses'), 'value' => $s['other_expenses'], 'definition' => $d['other_expenses']])</div>
    <div class="col-sm-6 col-xl-3">@include('report::admin.reports.partials.metric', ['key' => 'returns_reversal', 'title' => __('report::reports.metrics.returns_reversal'), 'value' => $s['returns_reversal']['revenue'], 'definition' => $d['returns_reversal'], 'hint' => __('report::reports.hints.returned_orders', ['count' => localized_number($s['returns_reversal']['orders']), 'cost' => money($s['returns_reversal']['cost'])])])</div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.summary.sales_vs_profit', ['granularity' => mb_strtolower($granularities[$granularity])]) }}</div>
            <div class="card-body">
                @include('report::admin.reports.partials.series-chart', ['series' => $series])
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.summary.orders_by_status') }}</div>
            <div class="card-body">
                @include('report::admin.reports.partials.status-chart', ['status' => $status])
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.summary.by_category') }}</div>
            <div class="card-body">
                @include('report::admin.reports.partials.category-chart', ['rows' => $categories])
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.summary.statement') }}</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0 align-middle" data-pnl>
                    <tbody>
                        <tr><td>{{ __('report::reports.summary.revenue_delivered') }}</td><td class="text-end">{{ money($s['delivered']['revenue']) }}</td></tr>
                        <tr><td class="ps-4 text-body-secondary">{{ __('report::reports.summary.returns_reversal') }}</td><td class="text-end text-danger">{{ money($s['returns_reversal']['revenue']) }}</td></tr>
                        <tr class="fw-semibold"><td>{{ __('report::reports.metrics.product_revenue') }}</td><td class="text-end">{{ money($s['product_revenue']) }}</td></tr>
                        <tr><td>{{ __('report::reports.metrics.product_cost') }}</td><td class="text-end">{{ money(\App\Support\Money::of($s['product_cost'])->multiply(-1)) }}</td></tr>
                        <tr class="fw-semibold"><td>{{ __('report::reports.metrics.gross_profit') }}</td><td class="text-end">{{ money($s['gross_profit']) }}</td></tr>
                        <tr><td>{{ __('report::reports.metrics.delivery_income') }}</td><td class="text-end">{{ money($s['delivery_income']) }}</td></tr>
                        <tr><td>{{ __('report::reports.metrics.delivery_expense') }}</td><td class="text-end">{{ money(\App\Support\Money::of($s['delivery_expense'])->multiply(-1)) }}</td></tr>
                        @foreach ($expenses as $row)
                            @continue($row['is_delivery_expense'] || $row['amount'] === '0.00')
                            <tr><td class="ps-4 text-body-secondary">{{ $row['name'] }}</td><td class="text-end text-body-secondary">{{ money(\App\Support\Money::of($row['amount'])->multiply(-1)) }}</td></tr>
                        @endforeach
                        <tr><td>{{ __('report::reports.metrics.other_expenses') }}</td><td class="text-end">{{ money(\App\Support\Money::of($s['other_expenses'])->multiply(-1)) }}</td></tr>
                        <tr class="fw-bold table-light"><td>{{ __('report::reports.metrics.net_profit') }}</td><td class="text-end @if (str_starts_with($s['net_profit'], '-')) text-danger @else text-success @endif">{{ money($s['net_profit']) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
