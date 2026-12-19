{{--
    Order progress from the order's own timestamps (no queries). The fill animates in (pages/account.js);
    without the motion layer it is simply drawn.
    @param \Modules\Order\Models\Order $order
--}}
@php
    $statusValue = $order->status instanceof \BackedEnum ? $order->status->value : (string) $order->status;
    $steps = [
        ['key' => 'pending', 'label' => __('user::account.orders.step_placed'), 'at' => $order->created_at],
        ['key' => 'confirmed', 'label' => __('user::account.orders.step_confirmed'), 'at' => $order->confirmed_at],
        ['key' => 'shipped', 'label' => __('user::account.orders.step_shipped'), 'at' => $order->shipped_at],
        ['key' => 'delivered', 'label' => __('user::account.orders.step_delivered'), 'at' => $order->delivered_at],
    ];
    $stopped = null;
    if ($statusValue === 'cancelled') {
        $stopped = ['label' => __('user::account.orders.step_cancelled'), 'at' => $order->cancelled_at];
    } elseif ($statusValue === 'returned') {
        $stopped = ['label' => __('user::account.orders.step_returned'), 'at' => $order->returned_at];
    }
    $rank = ['pending' => 0, 'confirmed' => 1, 'shipped' => 2, 'delivered' => 3];
    $reached = $rank[$statusValue] ?? -1;
    if ($stopped) {
        // Show the steps actually reached before the stop, then the stop itself.
        $reached = collect($steps)->filter(fn ($s) => $s['at'] !== null)->keys()->max() ?? 0;
        $steps = array_slice($steps, 0, $reached + 1);
    }
@endphp
<ol class="timeline-steps" aria-label="{{ __('user::account.orders.progress') }}">
    @foreach ($steps as $i => $step)
        @php($done = $i <= $reached)
        <li class="{{ $done ? 'done' : '' }} {{ ! $stopped && $i === $reached ? 'current' : '' }}" style="--i: {{ $i }}">
            <span class="dot" aria-hidden="true">@if ($done)<x-storefront::icon name="check" :size="12" />@endif</span>
            <span class="ts__label">{{ $step['label'] }}</span>
            @if ($done && $step['at'])<span class="when">{{ localized_date($step['at'], 'd M') }}</span>@endif
            <span class="sr-only">{{ $done ? __('user::account.orders.done') : __('user::account.orders.not_yet') }}</span>
        </li>
    @endforeach
    @if ($stopped)
        <li class="stopped">
            <span class="dot" aria-hidden="true"><x-storefront::icon name="close" :size="12" /></span>
            <span class="ts__label">{{ $stopped['label'] }}</span>
            @if ($stopped['at'])<span class="when">{{ localized_date($stopped['at'], 'd M') }}</span>@endif
        </li>
    @endif
</ol>
