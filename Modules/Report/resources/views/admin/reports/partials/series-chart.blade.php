{{-- Sales vs revenue vs gross profit line chart. $series from ReportService::salesSeries(). --}}
<div class="report-chart" data-chart="{{ json_encode([
    'chart' => ['type' => 'line', 'height' => 320, 'toolbar' => ['show' => false], 'fontFamily' => 'inherit'],
    'series' => [
        ['name' => __('report::reports.charts.sales'), 'data' => array_map(fn ($r) => (float) $r['sales'], $series)],
        ['name' => __('report::reports.charts.product_revenue'), 'data' => array_map(fn ($r) => (float) $r['revenue'], $series)],
        ['name' => __('report::reports.charts.gross_profit'), 'data' => array_map(fn ($r) => (float) $r['profit'], $series)],
    ],
    'xaxis' => ['categories' => array_column($series, 'label')],
    'stroke' => ['width' => 3, 'curve' => 'smooth'],
    'colors' => ['#4F46E5', '#12B5A6', '#F59E0B'],
    'dataLabels' => ['enabled' => false],
    'legend' => ['position' => 'top'],
    'money' => true,
]) }}"></div>
