<?php

namespace Modules\Courier\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A courier action that cannot be performed. The message is safe to show to an admin (never contains
 * credentials or raw API errors); the HTTP status says why (409 conflict, 422 not allowed).
 */
class CourierException extends HttpException
{
    public function __construct(string $message, int $status = 422)
    {
        parent::__construct($status, $message);
    }

    public static function notConfigured(string $label = 'Steadfast'): self
    {
        return new self(__('courier::courier.errors.not_configured', ['provider' => $label]), 422);
    }

    public static function orderNotBookable(string $status): self
    {
        return new self(__('courier::courier.errors.order_not_bookable', ['status' => $status]), 422);
    }

    public static function inProgress(): self
    {
        return new self(__('courier::courier.errors.in_progress'), 409);
    }

    public static function alreadyBooked(): self
    {
        return new self(__('courier::courier.errors.already_booked'), 409);
    }

    public static function cancelledByCourier(): self
    {
        return new self(__('courier::courier.errors.cancelled_by_courier'), 422);
    }

    public static function noConsignment(): self
    {
        return new self(__('courier::courier.errors.no_consignment'), 422);
    }
}
