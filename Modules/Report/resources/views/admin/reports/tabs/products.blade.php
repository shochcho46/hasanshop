<div class="card shadow-sm" style="border-radius:14px">
    <div class="card-body">
        <p class="small text-body-secondary mb-3">{{ $definitions['product_revenue'] }} {{ __('report::reports.tab.products_note') }}</p>
        @include('report::admin.reports.partials.net-table', ['rows' => $rows, 'nameLabel' => __('report::reports.table.product'), 'showSku' => true])
    </div>
</div>
