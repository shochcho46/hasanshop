<div class="card shadow-sm mb-3" style="border-radius:14px">
    <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.tab.sales_heading', ['granularity' => mb_strtolower($granularities[$granularity])]) }}</div>
    <div class="card-body">
        @include('report::admin.reports.partials.series-chart', ['series' => $series])
    </div>
</div>

<div class="card shadow-sm" style="border-radius:14px">
    <div class="card-body">
        <p class="small text-body-secondary">
            {!! __('report::reports.tab.sales_note') !!}
        </p>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 table-report">
                <thead class="table-light">
                    <tr><th>{{ __('report::reports.table.period') }}</th><th class="text-end">{{ __('report::reports.table.orders') }}</th><th class="text-end">{{ __('report::reports.table.sales') }}</th><th class="text-end">{{ __('report::reports.table.revenue') }}</th><th class="text-end">{{ __('report::reports.table.cost') }}</th><th class="text-end">{{ __('report::reports.table.gross_profit') }}</th></tr>
                </thead>
                <tbody>
                    @php($t = ['orders' => 0, 'sales' => \App\Support\Money::zero(), 'revenue' => \App\Support\Money::zero(), 'cost' => \App\Support\Money::zero(), 'profit' => \App\Support\Money::zero()])
                    @foreach ($series as $row)
                        @php($t = ['orders' => $t['orders'] + $row['orders'], 'sales' => $t['sales']->add($row['sales']), 'revenue' => $t['revenue']->add($row['revenue']), 'cost' => $t['cost']->add($row['cost']), 'profit' => $t['profit']->add($row['profit'])])
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td class="text-end">{{ localized_number($row['orders']) }}</td>
                            <td class="text-end">{{ money($row['sales']) }}</td>
                            <td class="text-end">{{ money($row['revenue']) }}</td>
                            <td class="text-end">{{ money($row['cost']) }}</td>
                            <td class="text-end fw-semibold @if (str_starts_with($row['profit'], '-')) text-danger @endif">{{ money($row['profit']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <th>{{ __('report::reports.total') }}</th>
                        <th class="text-end">{{ localized_number($t['orders']) }}</th>
                        <th class="text-end">{{ money($t['sales']) }}</th>
                        <th class="text-end">{{ money($t['revenue']) }}</th>
                        <th class="text-end">{{ money($t['cost']) }}</th>
                        <th class="text-end">{{ money($t['profit']) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
