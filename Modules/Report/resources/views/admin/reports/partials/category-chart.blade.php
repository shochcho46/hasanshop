{{-- Revenue / profit by category horizontal bar chart. $rows from ReportService::byCategory(). --}}
@if (empty($rows))
    <x-admin.empty-state :title="__('report::reports.empty.no_deliveries')" icon="bi bi-bar-chart" />
@else
    <div class="report-chart" data-chart="{{ json_encode([
        'chart' => ['type' => 'bar', 'height' => max(240, 60 + 38 * count($rows)), 'toolbar' => ['show' => false], 'fontFamily' => 'inherit'],
        'plotOptions' => ['bar' => ['horizontal' => true, 'borderRadius' => 4]],
        'series' => [
            ['name' => __('report::reports.charts.revenue'), 'data' => array_map(fn ($r) => (float) $r['revenue'], $rows)],
            ['name' => __('report::reports.charts.gross_profit'), 'data' => array_map(fn ($r) => (float) $r['profit'], $rows)],
        ],
        'xaxis' => ['categories' => array_column($rows, 'name')],
        'colors' => ['#4F46E5', '#12B5A6'],
        'dataLabels' => ['enabled' => false],
        'legend' => ['position' => 'top'],
        'moneyX' => true,
    ]) }}"></div>
@endif
