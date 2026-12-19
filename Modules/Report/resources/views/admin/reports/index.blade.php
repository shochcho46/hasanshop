@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('report::reports.title')" :subtitle="$tabs[$tab].' · '.$range->label().' ('.\Modules\Report\Support\DateRange::timezone().')'" :breadcrumbs="[__('report::reports.title') => null]">
    <x-slot:actions>
        @can('reports.export')
            <a href="{{ route('admin.reports.export', ['report' => $tab] + $query) }}" class="btn btn-outline-success" data-export>
                <i class="bi bi-filetype-csv"></i> {{ __('report::reports.export_csv') }}
            </a>
        @endcan
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        {{-- Period filter --}}
        <div class="card shadow-sm mb-3" style="border-radius:14px">
            <div class="card-body py-2">
                <form method="get" action="{{ route('admin.reports.index') }}" class="row g-2 align-items-end" id="reportPeriodForm">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="col-12 col-lg-auto">
                        <span class="form-label small d-block mb-1">{{ __('report::reports.period') }}</span>
                        <div class="btn-group flex-wrap" role="group" aria-label="{{ __('report::reports.period') }}">
                            @foreach ($presets as $value => $label)
                                <input type="radio" class="btn-check" name="period" id="period_{{ $value }}" value="{{ $value }}" @checked($period === $value)
                                       @if ($value !== 'custom') onchange="this.form.submit()" @endif>
                                <label class="btn btn-sm btn-outline-primary" for="period_{{ $value }}">{{ $label }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="col-6 col-md-auto" data-custom-range>
                        <label class="form-label small" for="from">{{ __('report::reports.from') }}</label>
                        <input type="date" id="from" name="from" value="{{ $period === 'custom' ? $range->fromDate() : '' }}" class="form-control form-control-sm @error('from') is-invalid @enderror">
                    </div>
                    <div class="col-6 col-md-auto" data-custom-range>
                        <label class="form-label small" for="to">{{ __('report::reports.to') }}</label>
                        <input type="date" id="to" name="to" value="{{ $period === 'custom' ? $range->toDate() : '' }}" class="form-control form-control-sm @error('to') is-invalid @enderror">
                    </div>
                    @if (in_array($tab, ['summary', 'sales'], true))
                        <div class="col-6 col-md-auto">
                            <label class="form-label small" for="granularity">{{ __('report::reports.group_by') }}</label>
                            <select id="granularity" name="granularity" class="form-select form-select-sm" onchange="this.form.submit()">
                                @foreach ($granularities as $value => $label)
                                    <option value="{{ $value }}" @selected($granularity === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-arrow-repeat"></i> {{ __('report::reports.apply') }}</button>
                    </div>
                </form>
                @if ($errors->any())
                    <div class="text-danger small mt-2">{{ $errors->first() }}</div>
                @endif
            </div>
        </div>

        {{-- Tabs --}}
        <ul class="nav nav-pills flex-nowrap overflow-auto mb-3 pb-1" role="tablist" style="white-space:nowrap">
            @foreach ($tabs as $key => $label)
                <li class="nav-item">
                    <a class="nav-link @if ($key === $tab) active @endif" @if ($key === $tab) aria-current="page" @endif
                       href="{{ route('admin.reports.index', ['tab' => $key] + $query) }}">{{ $label }}</a>
                </li>
            @endforeach
        </ul>

        @include('report::admin.reports.tabs.'.$tab)
    </div>
</div>
@endsection

@push('custome-css')
<style>
    .report-card .card-body { min-height: 104px; }
    .report-info { cursor: help; color: var(--bs-secondary-color); }
    .report-chart { min-height: 300px; }
    .table-report thead th { position: sticky; top: 0; z-index: 1; }
</style>
@endpush

@push('custome-js')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var i18n = @json(['locale' => app()->getLocale(), 'chartError' => __('report::reports.chart_error')]);
    var bnDigits = function (s) {
        return i18n.locale === 'bn' ? String(s).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : String(s);
    };
    if (window.bootstrap && bootstrap.Popover) {
        document.querySelectorAll('[data-bs-toggle="popover"]').forEach(function (el) {
            new bootstrap.Popover(el, { trigger: 'focus', container: 'body' });
        });
    }
    var form = document.getElementById('reportPeriodForm');
    function syncCustom() {
        var custom = form.querySelector('#period_custom').checked;
        form.querySelectorAll('[data-custom-range]').forEach(function (el) { el.classList.toggle('d-none', !custom); });
    }
    form.querySelectorAll('input[name="period"]').forEach(function (r) { r.addEventListener('change', syncCustom); });
    syncCustom();

    window.reportMoney = function (v) {
        var n = Number(v || 0);
        return bnDigits((n < 0 ? '-' : '') + '৳' + Math.abs(n).toLocaleString('en-US', { maximumFractionDigits: 2 }));
    };
    document.querySelectorAll('[data-chart]').forEach(function (el) {
        if (typeof ApexCharts === 'undefined') { var msg = document.createElement('div'); msg.className = 'text-body-secondary small p-3'; msg.textContent = i18n.chartError; el.replaceChildren(msg); return; }
        var cfg = JSON.parse(el.dataset.chart);
        if (cfg.money) {
            cfg.yaxis = { labels: { formatter: window.reportMoney } };
            cfg.tooltip = { y: { formatter: window.reportMoney } };
            delete cfg.money;
        }
        if (cfg.moneyX) {
            cfg.xaxis = Object.assign(cfg.xaxis || {}, { labels: { formatter: window.reportMoney } });
            cfg.tooltip = { x: { show: true }, y: { formatter: window.reportMoney } };
            delete cfg.moneyX;
        }
        if (cfg.count) {
            cfg.dataLabels = { formatter: function (v) { return bnDigits(Math.round(v) + '%'); } };
            cfg.tooltip = { y: { formatter: function (v) { return bnDigits(v); } } };
            delete cfg.count;
        }
        new ApexCharts(el, cfg).render();
    });
});
</script>
@endpush
