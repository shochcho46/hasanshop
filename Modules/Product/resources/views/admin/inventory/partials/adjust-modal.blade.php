<div class="modal fade" id="adjustModal" tabindex="-1" aria-labelledby="adjustModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content" id="adjustForm" action="{{ isset($product) && $product instanceof \Modules\Product\Models\Product ? route('admin.inventory.adjust', $product) : '' }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="adjustModalLabel">{{ __('product::inventory.adjust_stock') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('product::inventory.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3"><strong data-adjust-name>{{ isset($product) && $product instanceof \Modules\Product\Models\Product ? $product->tr('name') : '' }}</strong>
                    <span class="text-body-secondary">{!! __('product::inventory.now', ['stock' => '<span data-adjust-stock>'.e(isset($product) && $product instanceof \Modules\Product\Models\Product ? localized_number($product->stock_quantity) : '').'</span>']) !!}</span></p>
                <div class="mb-3">
                    <label class="form-label" for="adjust_quantity">{{ __('product::inventory.quantity_change') }}</label>
                    <input type="number" class="form-control" id="adjust_quantity" name="quantity" required step="1" placeholder="{{ __('product::inventory.quantity_placeholder') }}">
                    <div class="form-text">{{ __('product::inventory.quantity_help') }}</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="adjust_type">{{ __('product::inventory.type') }}</label>
                    <select class="form-select" id="adjust_type" name="type">
                        <option value="adjustment">{{ __('product::inventory.type_adjustment') }}</option>
                        <option value="correction">{{ __('product::inventory.type_correction') }}</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="adjust_reason">{{ __('product::inventory.reason') }}</label>
                    <input type="text" class="form-control" id="adjust_reason" name="reason" required maxlength="500" placeholder="{{ __('product::inventory.reason_placeholder') }}">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('product::inventory.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('product::inventory.save') }}</button>
            </div>
        </form>
    </div>
</div>

@push('custome-js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('adjustForm');
    document.querySelectorAll('.js-adjust').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.dataset.url;
            form.querySelector('[data-adjust-name]').textContent = btn.dataset.name;
            form.querySelector('[data-adjust-stock]').textContent = @json(app()->getLocale()) === 'bn' ? String(btn.dataset.stock).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : btn.dataset.stock;
        });
    });
});
</script>
@endpush
