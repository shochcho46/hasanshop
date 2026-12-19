<div class="card shadow-sm mb-3" style="border-radius:14px">
    <div class="card-body">
        @if (! empty($rows))
            <div class="mb-3">@include('report::admin.reports.partials.category-chart', ['rows' => $rows])</div>
        @endif
        <p class="small text-body-secondary">{{ __('report::reports.tab.categories_note') }}</p>
        @include('report::admin.reports.partials.net-table', ['rows' => $rows, 'nameLabel' => __('report::reports.table.category')])
    </div>
</div>
