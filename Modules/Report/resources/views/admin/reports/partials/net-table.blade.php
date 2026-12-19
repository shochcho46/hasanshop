{{-- By product / by category table. $rows, $nameLabel, $showSku --}}
@if (empty($rows))
    <x-admin.empty-state :title="__('report::reports.empty.no_deliveries_returns')" icon="bi bi-bar-chart"
        :message="__('report::reports.empty.no_deliveries_returns_message')" />
@else
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 table-report">
            <thead class="table-light">
                <tr>
                    <th>{{ $nameLabel }}</th>
                    @if ($showSku ?? false)<th>{{ __('report::reports.table.sku') }}</th>@endif
                    <th class="text-end">{{ __('report::reports.table.qty_net') }}</th>
                    <th class="text-end">{{ __('report::reports.table.revenue') }}</th>
                    <th class="text-end">{{ __('report::reports.table.cost') }}</th>
                    <th class="text-end">{{ __('report::reports.table.profit') }}</th>
                    <th class="text-end">{{ __('report::reports.table.margin') }}</th>
                </tr>
            </thead>
            <tbody>
                @php($totRevenue = \App\Support\Money::zero())
                @php($totCost = \App\Support\Money::zero())
                @php($totQty = 0)
                @foreach ($rows as $row)
                    @php($totRevenue = $totRevenue->add($row['revenue']))
                    @php($totCost = $totCost->add($row['cost']))
                    @php($totQty += $row['quantity'])
                    <tr>
                        <td class="fw-medium">{{ $row['name'] }}</td>
                        @if ($showSku ?? false)<td class="small text-body-secondary">{{ $row['sku'] ?? '—' }}</td>@endif
                        <td class="text-end">{{ localized_number($row['quantity']) }}</td>
                        <td class="text-end">{{ money($row['revenue']) }}</td>
                        <td class="text-end">{{ money($row['cost']) }}</td>
                        <td class="text-end fw-semibold @if (str_starts_with($row['profit'], '-')) text-danger @endif">{{ money($row['profit']) }}</td>
                        <td class="text-end">{{ localized_number($row['margin_percent']) }}%</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="table-light">
                @php($totProfit = $totRevenue->subtract($totCost))
                <tr>
                    <th>{{ __('report::reports.total') }}</th>
                    @if ($showSku ?? false)<th></th>@endif
                    <th class="text-end">{{ localized_number($totQty) }}</th>
                    <th class="text-end">{{ money($totRevenue) }}</th>
                    <th class="text-end">{{ money($totCost) }}</th>
                    <th class="text-end">{{ money($totProfit) }}</th>
                    <th class="text-end">{{ localized_number($totProfit->percentageOf($totRevenue)) }}%</th>
                </tr>
            </tfoot>
        </table>
    </div>
@endif
