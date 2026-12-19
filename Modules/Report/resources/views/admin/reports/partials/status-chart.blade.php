{{-- Orders-by-status donut. $status from ReportService::statusReport(). --}}
@if ($status['count'] === 0)
    <x-admin.empty-state :title="__('report::reports.empty.no_orders')" icon="bi bi-pie-chart" />
@else
    <div class="report-chart" data-chart="{{ json_encode([
        'chart' => ['type' => 'donut', 'height' => 300, 'fontFamily' => 'inherit'],
        'series' => array_column($status['rows'], 'count'),
        'labels' => array_column($status['rows'], 'label'),
        'colors' => ['#F59E0B', '#0EA5E9', '#4F46E5', '#10B981', '#94A3B8', '#EF4444'],
        'legend' => ['position' => 'bottom'],
        'count' => true,
    ]) }}"></div>
@endif
