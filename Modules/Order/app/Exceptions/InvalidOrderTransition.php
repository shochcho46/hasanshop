<?php

namespace Modules\Order\Exceptions;

use Modules\Order\Enums\OrderStatus;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Thrown by OrderStateMachine for a transition that CLAUDE.md §7 does not allow. Renders as HTTP 422.
 */
class InvalidOrderTransition extends HttpException
{
    public function __construct(
        public readonly ?OrderStatus $from,
        public readonly OrderStatus $to,
        ?string $message = null,
    ) {
        parent::__construct(422, $message ?? __('order::admin.invalid_transition', [
            'from' => $from?->label() ?? __('order::admin.nothing'),
            'to' => $to->label(),
        ]));
    }

    public static function between(?OrderStatus $from, OrderStatus $to): self
    {
        return new self($from, $to);
    }
}
