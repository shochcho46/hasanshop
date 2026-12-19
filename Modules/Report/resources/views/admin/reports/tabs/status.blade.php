<div class="row g-3">
    <div class="col-lg-5">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-body">
                @include('report::admin.reports.partials.status-chart', ['status' => $status])
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card shadow-sm h-100" style="border-radius:14px">
            <div class="card-body">
                <p class="small text-body-secondary">{{ $definitions['orders'] }}</p>
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>{{ __('report::reports.table.status') }}</th><th class="text-end">{{ __('report::reports.table.orders') }}</th><th class="text-end">{{ __('report::reports.table.value') }}</th></tr></thead>
                    <tbody>
                        @foreach ($status['rows'] as $row)
                            <tr>
                                <td><x-admin.status-badge :status="\Modules\Order\Enums\OrderStatus::from($row['status'])" /></td>
                                <td class="text-end">{{ localized_number($row['count']) }}</td>
                                <td class="text-end">{{ money($row['value']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light"><tr><th>{{ __('report::reports.total') }}</th><th class="text-end">{{ localized_number($status['count']) }}</th><th class="text-end">{{ money($status['value']) }}</th></tr></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
