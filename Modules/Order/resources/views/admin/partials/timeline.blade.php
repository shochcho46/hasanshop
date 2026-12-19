{{-- Status timeline from order_status_histories (status changes, fee changes, payments), newest first. --}}
<div class="card shadow-sm mb-3" style="border-radius:14px">
    <div class="card-header"><div class="card-title mb-0"><i class="bi bi-clock-history"></i> {{ __('order::admin.timeline') }}</div></div>
    <div class="card-body">
        @if ($order->histories->isEmpty())
            <div class="small text-body-secondary">{{ __('order::admin.no_history') }}</div>
        @else
            <ol class="list-unstyled mb-0 order-timeline">
                @foreach ($order->histories->reverse() as $history)
                    @php
                        $meta = $history->meta ?? [];
                        $type = $history->type();
                        $actor = $actors[$history->changed_by_type.':'.$history->changed_by_id] ?? __('order::admin.actor_system');
                        $icon = match (true) {
                            $type === 'fee_change' => 'bi-cash-stack text-info',
                            $type === 'payment' => 'bi-credit-card text-success',
                            $history->isStatusChange() => 'bi-arrow-right-circle text-'.$history->to_status->color(),
                            default => 'bi-dot',
                        };
                    @endphp
                    <li class="d-flex gap-2 mb-3" data-history-type="{{ $type }}">
                        <i class="bi {{ $icon }} fs-5 lh-1" aria-hidden="true"></i>
                        <div class="flex-grow-1">
                            <div class="fw-medium">
                                @if ($type === 'fee_change')
                                    {{ __('order::admin.fee_changed') }}
                                @elseif ($type === 'payment')
                                    {{ match ($meta['action'] ?? null) {
                                        'collection' => __('order::admin.payment_recorded'),
                                        'online_payment' => __('order::admin.online_payment_received'),
                                        'refund' => __('order::admin.payment_refunded'),
                                        'switch_to_cod' => __('order::admin.switched_to_cod'),
                                        default => __('order::admin.payment_update'),
                                    } }}
                                    @if (isset($meta['amount'])) · {{ money($meta['amount']) }} @endif
                                @elseif ($history->from_status === null)
                                    {{ __('order::admin.order_placed') }}
                                @elseif ($history->isStatusChange())
                                    {{ $history->from_status->label() }} → {{ $history->to_status->label() }}
                                @else
                                    {{ __('order::admin.update') }}
                                @endif
                            </div>
                            @if (isset($meta['delivery_fee']['old'], $meta['delivery_fee']['new']))
                                <div class="small">
                                    {{ __('order::admin.fee_change_line', ['old' => money($meta['delivery_fee']['old']), 'new' => money($meta['delivery_fee']['new'])]) }}
                                    @if (isset($meta['grand_total']['old'], $meta['grand_total']['new']))
                                        · {{ __('order::admin.total_change_line', ['old' => money($meta['grand_total']['old']), 'new' => money($meta['grand_total']['new'])]) }}
                                    @endif
                                </div>
                            @endif
                            @if (! empty($meta['stock_restored']))
                                <div class="small text-success">{{ __('order::admin.stock_restored') }}</div>
                            @endif
                            @if (! empty($meta['restocked']))
                                <div class="small text-success">{{ __('order::admin.items_restocked') }}</div>
                            @endif
                            {{-- The first row's stored note ("Order placed") repeats the heading; it is shown translated above. --}}
                            @if ($history->note && ! ($history->from_status === null && $history->note === 'Order placed'))
                                <div class="small" style="white-space:pre-line">{{ $history->note }}</div>
                            @endif
                            <div class="small text-body-secondary">{{ $actor }} · {{ localized_date($history->created_at, 'd M Y, h:i A') }}</div>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</div>
