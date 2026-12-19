<?php

namespace Modules\Order\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

/**
 * An order changed status through OrderStateMachine. Dispatched after the transaction commits.
 * Listeners: SMS notification here; the Payment module marks pending online payments failed on cancel.
 *
 * @property array<string, mixed> $meta the history row's meta (fee override, stock restored, ...)
 */
class OrderStatusChanged implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Order $order,
        public OrderStatus $from,
        public OrderStatus $to,
        public string $actorType,
        public ?int $actorId = null,
        public ?string $note = null,
        public array $meta = [],
    ) {}
}
