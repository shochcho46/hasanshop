@php($totalExp = array_reduce($expenses, fn ($c, $r) => $c->add($r['amount']), \App\Support\Money::zero()))
<div class="card shadow-sm" style="border-radius:14px">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-2">
            <p class="small text-body-secondary mb-0">{{ __('report::reports.tab.expenses_note') }}</p>
            @can('expenses.view')
                <a href="{{ route('admin.expenses.index', ['from' => $range->fromDate(), 'to' => $range->toDate()]) }}" class="btn btn-sm btn-outline-primary text-nowrap">{{ __('report::reports.tab.open_expenses') }}</a>
            @endcan
        </div>
        <table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>{{ __('report::reports.table.category') }}</th><th>{{ __('report::reports.table.type') }}</th><th class="text-end">{{ __('report::reports.table.expenses') }}</th><th class="text-end">{{ __('report::reports.table.amount') }}</th></tr></thead>
            <tbody>
                @foreach ($expenses as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td>@if ($row['is_delivery_expense'])<span class="badge text-bg-info">{{ __('report::reports.table.delivery_expense') }}</span>@else<span class="badge text-bg-light">{{ __('report::reports.table.operating') }}</span>@endif</td>
                        <td class="text-end">{{ localized_number($row['count']) }}</td>
                        <td class="text-end fw-semibold">{{ money($row['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="table-light"><tr><th colspan="3">{{ __('report::reports.total') }}</th><th class="text-end">{{ money($totalExp) }}</th></tr></tfoot>
        </table>
    </div>
</div>
