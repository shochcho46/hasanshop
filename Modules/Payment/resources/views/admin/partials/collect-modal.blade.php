{{--
    "Record payment" modal for an order (phase 08 embeds it on the admin order page):
        @can('payments.collect') @include('payment::admin.partials.collect-modal', ['order' => $order]) @endcan
    and opens it with a button: data-bs-toggle="modal" data-bs-target="#collectPaymentModal".
    Posts to admin.payments.collect; validation errors come back in the "collectPayment" error bag
    and reopen the modal.
--}}
@php
    $paymentService = app(\Modules\Payment\Services\PaymentService::class);
    $outstanding = $paymentService->outstanding($order);
    $collectErrors = $errors->getBag('collectPayment');
@endphp

<div class="modal fade" id="collectPaymentModal" tabindex="-1" aria-labelledby="collectPaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content" action="{{ route('admin.payments.collect', $order) }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="collectPaymentModalLabel">{{ __('payment::payment.collect.title', ['number' => $order->order_number]) }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('payment::payment.collect.close') }}"></button>
            </div>
            <div class="modal-body">
                <dl class="row small mb-3">
                    <dt class="col-6 fw-normal text-body-secondary">{{ __('payment::payment.collect.order_total') }}</dt><dd class="col-6 text-end mb-1">{{ money($order->grand_total) }}</dd>
                    <dt class="col-6 fw-normal text-body-secondary">{{ __('payment::payment.collect.collected') }}</dt><dd class="col-6 text-end mb-1">{{ money($order->paid_amount) }}</dd>
                    <dt class="col-6">{{ __('payment::payment.collect.outstanding') }}</dt><dd class="col-6 text-end fw-semibold mb-0">{{ money($outstanding->toDecimal()) }}</dd>
                </dl>

                @if ($order->status === \Modules\Order\Enums\OrderStatus::Cancelled)
                    <div class="alert alert-warning mb-0">{{ __('payment::payment.collect.cancelled') }}</div>
                @elseif ($outstanding->isZero())
                    <div class="alert alert-success mb-0">{{ __('payment::payment.collect.fully_paid') }}</div>
                @else
                    <div class="mb-3">
                        <label class="form-label" for="collect_amount">{{ __('payment::payment.collect.amount') }}</label>
                        <div class="input-group">
                            <input type="text" inputmode="decimal" class="form-control @if ($collectErrors->has('amount')) is-invalid @endif" id="collect_amount" name="amount"
                                   value="{{ old('amount', $outstanding->toDecimal()) }}" required pattern="\d{1,10}(\.\d{1,2})?">
                            <button type="button" class="btn btn-outline-secondary" data-fill-amount="{{ $outstanding->toDecimal() }}">{{ __('payment::payment.collect.full_amount') }}</button>
                            @if ($collectErrors->has('amount'))<div class="invalid-feedback">{{ $collectErrors->first('amount') }}</div>@endif
                        </div>
                        <div class="form-text">{{ __('payment::payment.collect.partial_help') }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="collect_paid_at">{{ __('payment::payment.collect.payment_date') }}</label>
                        <input type="date" class="form-control @if ($collectErrors->has('paid_at')) is-invalid @endif" id="collect_paid_at" name="paid_at"
                               value="{{ old('paid_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        @if ($collectErrors->has('paid_at'))<div class="invalid-feedback">{{ $collectErrors->first('paid_at') }}</div>@endif
                    </div>
                    <div>
                        <label class="form-label" for="collect_note">{{ __('payment::payment.collect.note') }} <span class="text-body-secondary">{{ __('payment::payment.collect.optional') }}</span></label>
                        <input type="text" class="form-control" id="collect_note" name="note" maxlength="500" value="{{ old('note') }}" placeholder="{{ __('payment::payment.collect.note_placeholder') }}">
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('payment::payment.collect.close') }}</button>
                @if ($order->status !== \Modules\Order\Enums\OrderStatus::Cancelled && ! $outstanding->isZero())
                    <button type="submit" class="btn btn-primary">{{ __('payment::payment.collect.submit') }}</button>
                @endif
            </div>
        </form>
    </div>
</div>

@push('custome-js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('collectPaymentModal');
    if (!modal) { return; }
    modal.querySelectorAll('[data-fill-amount]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            modal.querySelector('#collect_amount').value = btn.dataset.fillAmount;
        });
    });
    @if ($collectErrors->any())
        if (window.bootstrap) { window.bootstrap.Modal.getOrCreateInstance(modal).show(); }
    @endif
});
</script>
@endpush
