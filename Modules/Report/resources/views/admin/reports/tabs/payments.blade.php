@php($p = $payments)
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-4">@include('report::admin.reports.partials.metric', ['key' => 'collected', 'title' => __('report::reports.metrics.collected'), 'value' => $p['total'], 'definition' => $definitions['collected'], 'hint' => __('report::reports.hints.payments', ['count' => localized_number($p['count'])])])</div>
    <div class="col-sm-6 col-xl-4">@include('report::admin.reports.partials.metric', ['key' => 'refunded', 'title' => __('report::reports.metrics.refunded'), 'value' => $p['refunded'], 'definition' => __('report::reports.definitions.refunded')])</div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.tab.by_method') }}</div>
            <div class="card-body p-0">
                @if (empty($p['by_method']))
                    <x-admin.empty-state :title="__('report::reports.empty.no_payments')" icon="bi bi-cash-coin" />
                @else
                    <table class="table table-sm mb-0 align-middle">
                        <thead class="table-light"><tr><th>{{ __('report::reports.table.method') }}</th><th class="text-end">{{ __('report::reports.table.payments') }}</th><th class="text-end">{{ __('report::reports.table.amount') }}</th></tr></thead>
                        <tbody>
                            @foreach ($p['by_method'] as $row)
                                <tr><td>{{ $row['label'] }}</td><td class="text-end">{{ localized_number($row['count']) }}</td><td class="text-end fw-semibold">{{ money($row['amount']) }}</td></tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light"><tr><th>{{ __('report::reports.total') }}</th><th class="text-end">{{ localized_number($p['count']) }}</th><th class="text-end">{{ money($p['total']) }}</th></tr></tfoot>
                    </table>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-header bg-transparent fw-semibold">{{ __('report::reports.tab.by_day') }}</div>
            <div class="card-body p-0">
                @if (empty($p['by_day']))
                    <x-admin.empty-state :title="__('report::reports.empty.no_payments')" icon="bi bi-calendar3" />
                @else
                    <div class="table-responsive" style="max-height:460px">
                        <table class="table table-sm mb-0 align-middle table-report">
                            <thead class="table-light"><tr><th>{{ __('report::reports.table.date') }}</th><th class="text-end">{{ __('report::reports.table.payments') }}</th><th class="text-end">{{ __('report::reports.table.amount') }}</th></tr></thead>
                            <tbody>
                                @foreach ($p['by_day'] as $row)
                                    <tr><td>{{ app()->getLocale() === 'bn' ? bn_digits(\Illuminate\Support\Carbon::parse($row['date'])->translatedFormat('l, d F Y')) : \Illuminate\Support\Carbon::parse($row['date'])->format('D, d M Y') }}</td><td class="text-end">{{ localized_number($row['count']) }}</td><td class="text-end fw-semibold">{{ money($row['amount']) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
