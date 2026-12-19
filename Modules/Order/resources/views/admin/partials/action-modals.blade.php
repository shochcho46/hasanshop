{{--
    Status action modals for the admin order page. Only actions in allowedTransitions() are rendered; the
    server enforces the same rules (OrderStateMachine). Forms marked data-once disable their submit button
    after the first submit (duplicate-submit guard).
--}}
@use('Modules\Order\Enums\OrderStatus')
@php
    $allowed = $order->status->allowedTransitions();
    $itemsTotalPaisa = \App\Support\Money::of((string) $order->items_total)->toPaisa();
    $outstandingDecimal = $outstanding->toDecimal();
    $canCollect = $collectModal && auth('admin')->user()?->can('payments.collect');
@endphp

@can('orders.update')
    @if (in_array(OrderStatus::Confirmed, $allowed, true))
        <div class="modal fade" id="confirmOrderModal" tabindex="-1" aria-labelledby="confirmOrderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="post" action="{{ route('admin.orders.confirm', $order) }}" class="modal-content" data-once data-live-total>
                    @csrf
                    <input type="hidden" name="_modal" value="confirmOrderModal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="confirmOrderModalLabel">{{ __('order::admin.confirm_title', ['number' => $order->order_number]) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('order::admin.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="confirm_delivery_fee" class="form-label">{{ __('order::admin.fee_label') }}</label>
                            <input type="text" inputmode="decimal" id="confirm_delivery_fee" name="delivery_fee" class="form-control" required
                                   pattern="\d{1,8}(\.\d{1,2})?" value="{{ old('_modal') === 'confirmOrderModal' ? old('delivery_fee') : \App\Support\Money::of((string) $order->delivery_fee)->toDecimal() }}"
                                   data-fee-input data-items-paisa="{{ $itemsTotalPaisa }}">
                            <div class="form-text">{{ __('order::admin.current_fee', ['fee' => money($order->delivery_fee)]) }}</div>
                        </div>
                        <dl class="row small mb-3">
                            <dt class="col-6 fw-normal text-body-secondary">{{ __('order::admin.items_total') }}</dt><dd class="col-6 text-end mb-1">{{ money($order->items_total) }}</dd>
                            <dt class="col-6">{{ __('order::admin.new_grand_total') }}</dt><dd class="col-6 text-end fw-bold mb-0" data-total-preview>{{ money($order->grand_total) }}</dd>
                        </dl>
                        <div>
                            <label for="confirm_note" class="form-label">{{ __('order::admin.note') }} <span class="text-body-secondary">{{ __('order::admin.optional') }}</span></label>
                            <input type="text" id="confirm_note" name="note" maxlength="500" class="form-control" value="{{ old('_modal') === 'confirmOrderModal' ? old('note') : '' }}" placeholder="{{ __('order::admin.confirm_note_placeholder') }}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order::admin.close') }}</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle"></i> {{ __('order::admin.confirm_order') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (in_array($order->status, [OrderStatus::Pending, OrderStatus::Confirmed], true))
        <div class="modal fade" id="deliveryFeeModal" tabindex="-1" aria-labelledby="deliveryFeeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <form method="post" action="{{ route('admin.orders.delivery-fee', $order) }}" class="modal-content" data-once data-live-total>
                    @csrf
                    <input type="hidden" name="_modal" value="deliveryFeeModal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deliveryFeeModalLabel">{{ __('order::admin.edit_delivery_fee') }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('order::admin.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <label for="fee_delivery_fee" class="form-label">{{ __('order::admin.fee_label') }}</label>
                        <input type="text" inputmode="decimal" id="fee_delivery_fee" name="delivery_fee" class="form-control mb-2" required
                               pattern="\d{1,8}(\.\d{1,2})?" value="{{ old('_modal') === 'deliveryFeeModal' ? old('delivery_fee') : \App\Support\Money::of((string) $order->delivery_fee)->toDecimal() }}"
                               data-fee-input data-items-paisa="{{ $itemsTotalPaisa }}">
                        <div class="small mb-3">{{ __('order::admin.new_total') }} <strong data-total-preview>{{ money($order->grand_total) }}</strong></div>
                        <label for="fee_reason" class="form-label">{{ __('order::admin.reason') }} <span class="text-body-secondary">{{ __('order::admin.optional') }}</span></label>
                        <input type="text" id="fee_reason" name="reason" maxlength="500" class="form-control" value="{{ old('_modal') === 'deliveryFeeModal' ? old('reason') : '' }}">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order::admin.close') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('order::admin.save_fee') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (in_array(OrderStatus::Shipped, $allowed, true))
        <div class="modal fade" id="shipOrderModal" tabindex="-1" aria-labelledby="shipOrderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="post" action="{{ route('admin.orders.ship', $order) }}" class="modal-content" data-once>
                    @csrf
                    <input type="hidden" name="_modal" value="shipOrderModal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="shipOrderModalLabel">{{ __('order::admin.ship_title', ['number' => $order->order_number]) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('order::admin.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-body-secondary">{{ __('order::admin.ship_help') }}</p>
                        <label for="ship_note" class="form-label">{{ __('order::admin.note') }} <span class="text-body-secondary">{{ __('order::admin.optional') }}</span></label>
                        <input type="text" id="ship_note" name="note" maxlength="500" class="form-control" value="{{ old('_modal') === 'shipOrderModal' ? old('note') : '' }}">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order::admin.close') }}</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-truck"></i> {{ __('order::admin.mark_shipped') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (in_array(OrderStatus::Delivered, $allowed, true))
        <div class="modal fade" id="deliverOrderModal" tabindex="-1" aria-labelledby="deliverOrderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="post" action="{{ route('admin.orders.deliver', $order) }}" class="modal-content" data-once>
                    @csrf
                    <input type="hidden" name="_modal" value="deliverOrderModal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="deliverOrderModalLabel">{{ __('order::admin.deliver_title', ['number' => $order->order_number]) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('order::admin.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-body-secondary mb-3">{!! __('order::admin.deliver_help', ['amount' => '<strong>'.e(money($outstandingDecimal)).'</strong>']) !!}</p>
                        @if ($order->isCod() && $canCollect && ! $outstanding->isZero())
                            <div class="form-check mb-2">
                                <input class="form-check-input" type="checkbox" value="1" id="deliver_collect" name="collect_payment" data-toggle-target="#deliver-collect-fields"
                                       @checked(old('_modal') === 'deliverOrderModal' && old('collect_payment'))>
                                <label class="form-check-label" for="deliver_collect">{{ __('order::admin.cash_collected') }}</label>
                            </div>
                            <div id="deliver-collect-fields" class="row g-2 mb-3 ps-4">
                                <div class="col-6">
                                    <label for="deliver_amount" class="form-label small">{{ __('order::admin.amount') }}</label>
                                    <input type="text" inputmode="decimal" id="deliver_amount" name="amount" class="form-control form-control-sm" pattern="\d{1,10}(\.\d{1,2})?"
                                           value="{{ old('_modal') === 'deliverOrderModal' && old('amount') ? old('amount') : $outstandingDecimal }}">
                                </div>
                                <div class="col-6">
                                    <label for="deliver_paid_at" class="form-label small">{{ __('order::admin.date') }}</label>
                                    <input type="date" id="deliver_paid_at" name="paid_at" class="form-control form-control-sm" max="{{ now()->toDateString() }}"
                                           value="{{ old('_modal') === 'deliverOrderModal' && old('paid_at') ? old('paid_at') : now()->toDateString() }}">
                                </div>
                            </div>
                        @endif
                        <label for="deliver_note" class="form-label">{{ __('order::admin.note') }} <span class="text-body-secondary">{{ __('order::admin.optional') }}</span></label>
                        <input type="text" id="deliver_note" name="note" maxlength="500" class="form-control" value="{{ old('_modal') === 'deliverOrderModal' ? old('note') : '' }}">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order::admin.close') }}</button>
                        <button type="submit" class="btn btn-success"><i class="bi bi-box-seam"></i> {{ __('order::admin.mark_delivered') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endcan

@can('orders.cancel')
    @if (in_array(OrderStatus::Cancelled, $allowed, true))
        <div class="modal fade" id="cancelOrderModal" tabindex="-1" aria-labelledby="cancelOrderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="post" action="{{ route('admin.orders.cancel', $order) }}" class="modal-content" data-once>
                    @csrf
                    <input type="hidden" name="_modal" value="cancelOrderModal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="cancelOrderModalLabel">{{ __('order::admin.cancel_title', ['number' => $order->order_number]) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('order::admin.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning small">
                            @if ($order->hasRestoredStock())
                                {{ __('order::admin.stock_already_restored') }}
                            @else
                                {{ trans_choice('order::admin.stock_will_restore', $restorableUnits, ['count' => localized_number($restorableUnits)]) }}
                            @endif
                            @if (! \App\Support\Money::of((string) $order->paid_amount)->isZero())
                                <div class="mt-1">{{ __('order::admin.already_paid_refund', ['amount' => money($order->paid_amount)]) }}</div>
                            @endif
                            {{ __('order::admin.cannot_undo') }}
                        </div>
                        <label for="cancel_reason" class="form-label">{{ __('order::admin.reason') }} <span class="text-danger">*</span></label>
                        <textarea id="cancel_reason" name="reason" rows="2" minlength="3" maxlength="500" class="form-control" required>{{ old('_modal') === 'cancelOrderModal' ? old('reason') : '' }}</textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order::admin.keep_order') }}</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-x-circle"></i> {{ __('order::admin.cancel_order') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if (in_array(OrderStatus::Returned, $allowed, true))
        <div class="modal fade" id="returnOrderModal" tabindex="-1" aria-labelledby="returnOrderModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="post" action="{{ route('admin.orders.return', $order) }}" class="modal-content" data-once>
                    @csrf
                    <input type="hidden" name="_modal" value="returnOrderModal">
                    <div class="modal-header">
                        <h5 class="modal-title" id="returnOrderModalLabel">{{ __('order::admin.return_title', ['number' => $order->order_number]) }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('order::admin.close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-warning small">
                            {{ __('order::admin.return_warning') }}
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" value="1" id="return_restock" name="restock" @checked(old('_modal') === 'returnOrderModal' && old('restock')) @disabled($order->hasRestoredStock())>
                            <label class="form-check-label" for="return_restock">
                                {{ trans_choice('order::admin.restock_items', $restorableUnits, ['count' => localized_number($restorableUnits)]) }}
                                <span class="d-block small text-body-secondary">{{ __('order::admin.restock_help') }}</span>
                            </label>
                        </div>
                        <label for="return_reason" class="form-label">{{ __('order::admin.reason') }} <span class="text-danger">*</span></label>
                        <textarea id="return_reason" name="reason" rows="2" minlength="3" maxlength="500" class="form-control" required>{{ old('_modal') === 'returnOrderModal' ? old('reason') : '' }}</textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('order::admin.close') }}</button>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-arrow-return-left"></i> {{ __('order::admin.mark_returned') }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endcan

@push('custome-js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Duplicate-submit guard: disable the submit button after the first submit.
    document.querySelectorAll('form[data-once]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.submitted === '1') { e.preventDefault(); return; }
            form.dataset.submitted = '1';
            form.querySelectorAll('button[type="submit"]').forEach(function (b) {
                b.disabled = true;
                b.insertAdjacentHTML('afterbegin', '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');
            });
        });
    });

    // Live total preview (display only; the server recomputes with integer paisa).
    function toPaisa(value) {
        var m = /^\s*(\d{1,8})(?:\.(\d{1,2}))?\s*$/.exec(value || '');
        if (!m) { return null; }
        return parseInt(m[1], 10) * 100 + parseInt(((m[2] || '') + '00').slice(0, 2), 10);
    }
    function format(paisa) {
        var taka = Math.floor(paisa / 100), rest = paisa % 100;
        var text = '৳' + taka.toLocaleString('en-US') + (rest ? '.' + String(rest).padStart(2, '0') : '');
        // Bangla i18n: display digits follow the admin's language (the input value itself stays ASCII).
        return @json(app()->getLocale()) === 'bn' ? text.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : text;
    }
    document.querySelectorAll('form[data-live-total]').forEach(function (form) {
        var input = form.querySelector('[data-fee-input]');
        var preview = form.querySelector('[data-total-preview]');
        if (!input || !preview) { return; }
        var items = parseInt(input.dataset.itemsPaisa, 10);
        input.addEventListener('input', function () {
            var fee = toPaisa(input.value);
            preview.textContent = fee === null ? '—' : format(items + fee);
        });
    });

    // "Cash collected?" toggles the amount/date fields.
    document.querySelectorAll('[data-toggle-target]').forEach(function (box) {
        var target = document.querySelector(box.dataset.toggleTarget);
        if (!target) { return; }
        var sync = function () {
            target.classList.toggle('d-none', !box.checked);
            target.querySelectorAll('input').forEach(function (i) { i.required = box.checked; });
        };
        box.addEventListener('change', sync);
        sync();
    });

    // Reopen the modal after a validation error, or open it from the list's quick action (?action=confirm).
    var reopen = @json($errors->getBag('orderAction')->any() ? old('_modal') : null);
    var params = new URLSearchParams(window.location.search);
    if (!reopen && params.get('action') === 'confirm') { reopen = 'confirmOrderModal'; }
    var modal = reopen ? document.getElementById(reopen) : null;
    if (modal && window.bootstrap) { window.bootstrap.Modal.getOrCreateInstance(modal).show(); }
});
</script>
@endpush
