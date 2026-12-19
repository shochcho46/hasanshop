{{--
    Admin dashboard (phase 11). Every value is prepared by Modules\Admin\Services\DashboardService
    (ReportService::dashboard() + OrderService); this view runs no queries.
--}}
@extends('layouts.app')

@section('title', __('admin::dashboard.title'))

@php
    $admin = auth('admin')->user();
    $att = $attention;
    $canUpdateOrders = $admin->can('orders.update');
    $reportsUrl = $admin->can('reports.view') && Route::has('admin.reports.index') ? route('admin.reports.index', ['period' => 'custom', 'from' => $range->fromDate(), 'to' => $range->toDate()]) : null;
    $orderListUrl = fn (?string $status = null) => $admin->can('orders.view') && Route::has('admin.orders.index')
        ? route('admin.orders.index', array_filter(['status' => $status])) : null;
    $hour = (int) now()->format('G');
    $greetingKey = $hour < 12 ? 'greeting_morning' : ($hour < 17 ? 'greeting_afternoon' : 'greeting_evening');
@endphp

@section('content')
<div class="app-content pt-3">
    <div class="container-fluid">

        {{-- Hero + period switcher --}}
        <section class="dash-hero" aria-labelledby="dash-title">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="min-w-0">
                    <h1 id="dash-title">{{ __('admin::dashboard.'.$greetingKey, ['name' => (string) \Illuminate\Support\Str::of($admin->name)->before(' ')]) }}</h1>
                    <p>{{ $periods[$period] }} · {{ $range->fromDate() === $range->toDate() ? localized_date($range->fromDate()) : localized_date($range->fromDate()).' – '.localized_date($range->toDate()) }}
                        @if (! empty($report['generated_at']))
                            · {{ __('admin::dashboard.updated', ['time' => bn_digits(\Illuminate\Support\Carbon::parse($report['generated_at'])->diffForHumans())]) }}
                        @endif
                    </p>
                </div>
                <nav class="period-switch" aria-label="{{ __('admin::dashboard.period') }}">
                    @foreach ($periods as $key => $label)
                        <a href="{{ route('admin.dashboard', ['period' => $key]) }}" class="{{ $period === $key ? 'active' : '' }}" @if ($period === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
        </section>

        @unless ($hasActivity)
            <div class="card mb-3">
                <x-admin.empty-state icon="bi bi-stars" :title="__('admin::dashboard.empty_activity_title')"
                    :message="__('admin::dashboard.empty_activity_message')">
                    @if ($admin->can('products.create') && Route::has('admin.products.create'))
                        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> {{ __('admin::dashboard.add_product') }}</a>
                    @endif
                    @if ($admin->can('settings.view') && Route::has('admin.settings.edit'))
                        <a href="{{ route('admin.settings.edit', 'general') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-gear"></i> {{ __('admin::dashboard.store_settings') }}</a>
                    @endif
                </x-admin.empty-state>
            </div>
        @endunless

        {{-- Orders --}}
        <h2 class="dash-section-title">{{ __('admin::dashboard.sections.orders') }}</h2>
        <div class="row g-3" data-dashboard-cards="orders">
            @foreach ($orderCards as $card)
                <div class="col-6 col-md-4 col-xl-2">
                    <x-admin.stat-card :title="$card['title']" :value="$card['value']" :icon="$card['icon']" :variant="$card['variant']"
                        :info="$card['info']" :href="$orderListUrl($card['status'])" data-card="{{ $card['key'] }}" />
                </div>
            @endforeach
        </div>

        {{-- Money --}}
        <h2 class="dash-section-title">{{ __('admin::dashboard.sections.money') }}</h2>
        <div class="row g-3" data-dashboard-cards="money">
            @foreach ($moneyCards as $card)
                <div class="col-6 col-xl-3">
                    <x-admin.stat-card :title="$card['title']" :value="$card['value']" :icon="$card['icon']" :variant="$card['variant']"
                        :info="$card['info']" :negative="$card['negative']" data-card="{{ $card['key'] }}" />
                </div>
            @endforeach
        </div>

        {{-- Profit --}}
        <h2 class="dash-section-title">{{ __('admin::dashboard.sections.profit') }}</h2>
        <div class="row g-3" data-dashboard-cards="profit">
            @foreach ($profitCards as $card)
                <div class="col-6 col-xl-3">
                    <x-admin.stat-card :title="$card['title']" :value="$card['value']" :icon="$card['icon']" :variant="$card['variant']"
                        :info="$card['info']" :negative="$card['negative']" data-card="{{ $card['key'] }}" />
                </div>
            @endforeach
        </div>
        @if ($reportsUrl)
            <p class="small text-body-secondary mt-2 mb-0">
                {{ __('admin::dashboard.expense_note', ['delivery' => money($report['cards']['delivery_expense'] ?? '0'), 'other' => money($report['cards']['other_expenses'] ?? '0')]) }}
                <a href="{{ $reportsUrl }}">{{ __('admin::dashboard.open_pl') }} <i class="bi bi-arrow-right-short"></i></a>
            </p>
        @endif

        {{-- Charts --}}
        <h2 class="dash-section-title">{{ __('admin::dashboard.sections.trends') }}</h2>
        <div class="row g-3">
            <div class="col-xl-8">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">{{ __('admin::dashboard.chart.sales_vs_profit') }}</h3>
                        <span class="small text-body-secondary">{{ __('admin::dashboard.chart.last_30_days') }}</span>
                    </div>
                    <div class="card-body">
                        @if ($charts['sales']['hasData'])
                            <div class="dash-chart" data-apex-chart="{{ json_encode([
                                'chart' => ['type' => 'area', 'height' => 300, 'toolbar' => ['show' => false], 'fontFamily' => 'inherit', 'zoom' => ['enabled' => false]],
                                'series' => [
                                    ['name' => __('admin::dashboard.chart.series_sales'), 'data' => $charts['sales']['sales']],
                                    ['name' => __('admin::dashboard.chart.series_profit'), 'data' => $charts['sales']['profit']],
                                ],
                                'xaxis' => ['categories' => $charts['sales']['categories'], 'tickAmount' => 8, 'labels' => ['rotate' => 0, 'hideOverlappingLabels' => true]],
                                'colors' => ['#4F46E5', '#12B5A6'],
                                'stroke' => ['width' => 2.5, 'curve' => 'smooth'],
                                'fill' => ['type' => 'gradient', 'gradient' => ['shadeIntensity' => 1, 'opacityFrom' => .35, 'opacityTo' => .02, 'stops' => [0, 95]]],
                                'dataLabels' => ['enabled' => false],
                                'legend' => ['position' => 'top', 'horizontalAlign' => 'left'],
                                'grid' => ['borderColor' => '#EEF2F7', 'strokeDashArray' => 4],
                                'money' => true,
                            ]) }}"></div>
                        @else
                            <x-admin.empty-state compact icon="bi bi-graph-up" :title="__('admin::dashboard.chart.no_sales')" :message="__('admin::dashboard.chart.no_sales_message')" />
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">{{ __('admin::dashboard.chart.order_status') }}</h3>
                        <span class="small text-body-secondary">{{ $periods[$period] }}</span>
                    </div>
                    <div class="card-body">
                        @if ($charts['status']['hasData'])
                            <div class="dash-chart-sm" data-apex-chart="{{ json_encode([
                                'chart' => ['type' => 'donut', 'height' => 290, 'fontFamily' => 'inherit'],
                                'series' => $charts['status']['values'],
                                'labels' => $charts['status']['labels'],
                                'colors' => ['#F59E0B', '#0EA5E9', '#4F46E5', '#16A34A', '#94A3B8', '#DC2626'],
                                'legend' => ['position' => 'bottom'],
                                'dataLabels' => ['enabled' => false],
                                'stroke' => ['width' => 2],
                                'plotOptions' => ['pie' => ['donut' => ['size' => '68%', 'labels' => ['show' => true, 'total' => ['show' => true, 'label' => __('admin::dashboard.chart.orders')]]]]],
                            ]) }}"></div>
                        @else
                            <x-admin.empty-state compact icon="bi bi-pie-chart" :title="__('admin::dashboard.chart.no_orders_period')" />
                        @endif
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-xl-12">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">{{ __('admin::dashboard.chart.top_products') }}</h3>
                        <span class="small text-body-secondary">{{ $periods[$period] }} · {{ __('admin::dashboard.chart.delivered_orders') }}</span>
                    </div>
                    <div class="card-body">
                        @if ($charts['top']['hasData'])
                            <div class="dash-chart-sm" data-apex-chart="{{ json_encode([
                                'chart' => ['type' => 'bar', 'height' => 280, 'toolbar' => ['show' => false], 'fontFamily' => 'inherit'],
                                'series' => [['name' => __('admin::dashboard.chart.revenue'), 'data' => $charts['top']['revenue']]],
                                'xaxis' => ['categories' => $charts['top']['labels']],
                                'plotOptions' => ['bar' => ['horizontal' => true, 'borderRadius' => 6, 'barHeight' => '58%', 'distributed' => true]],
                                'colors' => ['#4F46E5', '#6366F1', '#12B5A6', '#14B8A6', '#0EA5E9'],
                                'legend' => ['show' => false],
                                'dataLabels' => ['enabled' => false],
                                'grid' => ['borderColor' => '#EEF2F7', 'strokeDashArray' => 4],
                                'money' => true,
                            ]) }}"></div>
                        @else
                            <x-admin.empty-state compact icon="bi bi-trophy" :title="__('admin::dashboard.chart.no_delivered')" :message="__('admin::dashboard.chart.no_delivered_message')" />
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Needs attention --}}
        @if (collect($att)->filter()->isNotEmpty())
            <h2 class="dash-section-title">{{ __('admin::dashboard.sections.attention') }}</h2>
            <div class="row g-3">
                @if ($att['pending'] !== null)
                    <div class="col-md-6 col-xl-3">
                        <div class="card attention-card h-100">
                            <div class="card-header">
                                <div class="title-wrap"><span class="ico bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span><h3 class="card-title">{{ __('admin::dashboard.attention.pending_orders') }}</h3></div>
                                <span class="attention-count bg-warning-subtle text-warning-emphasis">{{ localized_number($att['pending']['count']) }}</span>
                            </div>
                            <div class="card-body py-2">
                                @if ($att['pending']['items']->isEmpty())
                                    <x-admin.empty-state compact icon="bi bi-check2-all" :title="__('admin::dashboard.attention.all_caught_up')" :message="__('admin::dashboard.attention.no_pending')" />
                                @else
                                    <ul class="attention-list">
                                        @foreach ($att['pending']['items'] as $order)
                                            <li>
                                                <div class="min-w-0">
                                                    <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                                    <div class="meta text-truncate">{{ $order->customer_name }} · {{ money($order->grand_total) }} · {{ bn_digits((string) $order->created_at?->diffForHumans()) }}</div>
                                                </div>
                                                @if ($canUpdateOrders)
                                                    <a href="{{ route('admin.orders.show', ['order' => $order, 'action' => 'confirm']) }}" class="btn btn-sm btn-outline-primary flex-shrink-0">{{ __('admin::dashboard.attention.confirm') }}</a>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if ($att['pending']['count'] > $att['pending']['items']->count())
                                        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="small d-inline-block mt-2">{{ __('admin::dashboard.attention.view_all_pending', ['count' => localized_number($att['pending']['count'])]) }}</a>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if ($att['lowStock'] !== null)
                    <div class="col-md-6 col-xl-3">
                        <div class="card attention-card h-100">
                            <div class="card-header">
                                <div class="title-wrap"><span class="ico bg-danger-subtle text-danger"><i class="bi bi-boxes"></i></span><h3 class="card-title">{{ __('admin::dashboard.attention.low_stock') }}</h3></div>
                                <span class="attention-count bg-danger-subtle text-danger-emphasis" title="{{ __('admin::dashboard.attention.low_stock_count', ['low' => localized_number($att['lowStock']['count']), 'out' => localized_number($att['lowStock']['outOfStock'])]) }}">{{ localized_number($att['lowStock']['count'] + $att['lowStock']['outOfStock']) }}</span>
                            </div>
                            <div class="card-body py-2">
                                @if ($att['lowStock']['items']->isEmpty())
                                    <x-admin.empty-state compact icon="bi bi-check2-all" :title="__('admin::dashboard.attention.stock_healthy')" :message="__('admin::dashboard.attention.stock_healthy_message')" />
                                @else
                                    <ul class="attention-list">
                                        @foreach ($att['lowStock']['items'] as $product)
                                            <li>
                                                <div class="min-w-0">
                                                    <a href="{{ Route::has('admin.inventory.movements') ? route('admin.inventory.movements', $product) : '#' }}" class="fw-semibold text-truncate d-block">{{ method_exists($product, 'tr') ? $product->tr('name') : $product->name }}</a>
                                                    <div class="meta">{{ $product->sku ?: __('admin::dashboard.attention.no_sku') }}</div>
                                                </div>
                                                <x-admin.status-badge :status="(int) $product->stock_quantity <= 0 ? 'out_of_stock' : 'low_stock'" :label="(int) $product->stock_quantity <= 0 ? __('admin::dashboard.attention.out_of_stock') : __('admin::dashboard.attention.left', ['count' => localized_number((int) $product->stock_quantity)])" />
                                            </li>
                                        @endforeach
                                    </ul>
                                    <a href="{{ route('admin.inventory.index', ['stock' => 'low_stock']) }}" class="small d-inline-block mt-2">{{ __('admin::dashboard.attention.open_inventory') }}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if ($att['failedShipments'] !== null)
                    <div class="col-md-6 col-xl-3">
                        <div class="card attention-card h-100">
                            <div class="card-header">
                                <div class="title-wrap"><span class="ico bg-danger-subtle text-danger"><i class="bi bi-truck"></i></span><h3 class="card-title">{{ __('admin::dashboard.attention.failed_bookings') }}</h3></div>
                                <span class="attention-count bg-danger-subtle text-danger-emphasis">{{ localized_number($att['failedShipments']['count']) }}</span>
                            </div>
                            <div class="card-body py-2">
                                @if ($att['failedShipments']['items']->isEmpty())
                                    <x-admin.empty-state compact icon="bi bi-check2-all" :title="__('admin::dashboard.attention.no_failed')" :message="__('admin::dashboard.attention.no_failed_message')" />
                                @else
                                    <ul class="attention-list">
                                        @foreach ($att['failedShipments']['items'] as $shipment)
                                            <li>
                                                <div class="min-w-0">
                                                    @if ($shipment->order && $admin->can('orders.view'))
                                                        <a href="{{ route('admin.orders.show', $shipment->order) }}" class="fw-semibold">{{ $shipment->order->order_number }}</a>
                                                    @else
                                                        <span class="fw-semibold">{{ $shipment->order?->order_number ?? __('admin::dashboard.attention.order_number', ['id' => $shipment->order_id]) }}</span>
                                                    @endif
                                                    <div class="meta text-truncate" title="{{ $shipment->last_error }}">{{ \Illuminate\Support\Str::limit($shipment->last_error ?: __('admin::dashboard.attention.booking_failed'), 60) }}</div>
                                                </div>
                                                <a href="{{ route('admin.courier.show', $shipment) }}" class="btn btn-sm btn-outline-secondary flex-shrink-0">{{ __('admin::dashboard.attention.details') }}</a>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <a href="{{ route('admin.courier.index', ['status' => 'failed']) }}" class="small d-inline-block mt-2">{{ __('admin::dashboard.attention.view_all_failed') }}</a>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @if ($att['staleCod'] !== null)
                    <div class="col-md-6 col-xl-3">
                        <div class="card attention-card h-100">
                            <div class="card-header">
                                <div class="title-wrap"><span class="ico bg-warning-subtle text-warning"><i class="bi bi-cash-stack"></i></span><h3 class="card-title">{{ __('admin::dashboard.attention.stale_cod', ['days' => localized_number(\Modules\Admin\Services\DashboardService::STALE_COD_DAYS)]) }}</h3></div>
                                <span class="attention-count bg-warning-subtle text-warning-emphasis">{{ localized_number($att['staleCod']['count']) }}</span>
                            </div>
                            <div class="card-body py-2">
                                @if ($att['staleCod']['items']->isEmpty())
                                    <x-admin.empty-state compact icon="bi bi-check2-all" :title="__('admin::dashboard.attention.nothing_overdue')" :message="__('admin::dashboard.attention.nothing_overdue_message')" />
                                @else
                                    <div class="small text-body-secondary mb-1">{{ __('admin::dashboard.attention.outstanding') }} <strong class="text-body" data-stale-cod-total>{{ money($att['staleCod']['total']) }}</strong></div>
                                    <ul class="attention-list">
                                        @foreach ($att['staleCod']['items'] as $order)
                                            @php($due = \App\Support\Money::of($order->grand_total)->subtract($order->paid_amount))
                                            <li>
                                                <div class="min-w-0">
                                                    <a href="{{ route('admin.orders.show', $order) }}" class="fw-semibold">{{ $order->order_number }}</a>
                                                    <div class="meta text-truncate">{{ $order->customer_name }} · {{ __('admin::dashboard.attention.delivered_ago', ['time' => bn_digits((string) $order->delivered_at?->diffForHumans())]) }}</div>
                                                </div>
                                                <span class="fw-semibold tabular text-nowrap">{{ money($due->toDecimal()) }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Recent orders --}}
        @if ($recentOrders !== null)
            <h2 class="dash-section-title">{{ __('admin::dashboard.sections.recent') }}</h2>
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">{{ __('admin::dashboard.recent.latest') }}</h3>
                    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-primary">{{ __('admin::dashboard.recent.all_orders') }}</a>
                </div>
                <div class="card-body p-0">
                    @if ($recentOrders->isEmpty())
                        <x-admin.empty-state icon="bi bi-bag" :title="__('admin::dashboard.recent.empty_title')" :message="__('admin::dashboard.recent.empty_message')" />
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('admin::dashboard.recent.order') }}</th>
                                        <th scope="col">{{ __('admin::dashboard.recent.customer') }}</th>
                                        <th scope="col" class="text-end">{{ __('admin::dashboard.recent.total') }}</th>
                                        <th scope="col">{{ __('admin::dashboard.recent.payment') }}</th>
                                        <th scope="col">{{ __('admin::dashboard.recent.status') }}</th>
                                        <th scope="col">{{ __('admin::dashboard.recent.placed') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($recentOrders as $order)
                                        <tr>
                                            <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                                                <div class="small text-body-secondary">{{ trans_choice('admin::dashboard.recent.items', (int) $order->items_count, ['count' => localized_number((int) $order->items_count)]) }}</div></td>
                                            <td>{{ $order->customer_name }}<div class="small text-body-secondary">{{ $order->customer_phone }}</div></td>
                                            <td class="text-end fw-semibold">{{ money($order->grand_total) }}</td>
                                            <td><x-admin.status-badge :status="$order->payment_status" /><div class="small text-body-secondary">{{ $order->paymentMethodLabel() }}</div></td>
                                            <td><x-admin.status-badge :status="$order->status" /></td>
                                            <td class="text-nowrap small">{{ localized_date($order->created_at, 'd M, h:i A') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>
</div>
@endsection

@push('custome-js')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    // Bangla i18n: labels come translated from the server; numbers switch to Bangla digits in bn.
    var i18n = {!! json_encode([
        'locale' => app()->getLocale(),
        'loadError' => __('admin::dashboard.chart.load_error'),
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};
    var currency = {!! json_encode(function_exists('setting') ? (string) setting('general.currency_symbol', '৳') : '৳', JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!};
    var digits = function (s) {
        s = String(s);
        return i18n.locale === 'bn' ? s.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : s;
    };
    var num = function (value) {
        return digits((Number(value) || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }));
    };
    var fmt = function (value) {
        var n = Number(value) || 0;
        return (n < 0 ? '-' : '') + currency + digits(Math.abs(n).toLocaleString('en-US', { maximumFractionDigits: 2 }));
    };
    document.querySelectorAll('[data-apex-chart]').forEach(function (el) {
        if (typeof ApexCharts === 'undefined') {
            var msg = document.createElement('div');
            msg.className = 'text-body-secondary small p-3';
            msg.textContent = i18n.loadError;
            el.innerHTML = '';
            el.appendChild(msg);
            return;
        }
        var cfg = JSON.parse(el.getAttribute('data-apex-chart'));
        if (cfg.money) {
            delete cfg.money;
            cfg.yaxis = { labels: { formatter: fmt } };
            cfg.tooltip = { y: { formatter: fmt } };
            if (cfg.plotOptions && cfg.plotOptions.bar && cfg.plotOptions.bar.horizontal) {
                cfg.xaxis = Object.assign({}, cfg.xaxis, { labels: { formatter: fmt } });
                cfg.yaxis = { labels: { maxWidth: 180 } };
            }
        } else if (i18n.locale === 'bn') {
            cfg.tooltip = { y: { formatter: num } };
            var donut = cfg.plotOptions && cfg.plotOptions.pie && cfg.plotOptions.pie.donut && cfg.plotOptions.pie.donut.labels;
            if (donut) {
                donut.value = Object.assign({}, donut.value, { formatter: num });
                donut.total = Object.assign({}, donut.total, { formatter: function (w) {
                    return num(w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0));
                } });
            }
        }
        var horizontal = cfg.plotOptions && cfg.plotOptions.bar && cfg.plotOptions.bar.horizontal;
        if (i18n.locale === 'bn' && !horizontal && cfg.xaxis && Array.isArray(cfg.xaxis.categories)) {
            cfg.xaxis.categories = cfg.xaxis.categories.map(digits);
        }
        new ApexCharts(el, cfg).render();
    });
})();
</script>
@endpush
