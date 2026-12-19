<?php

namespace Modules\Order\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** The delivery fee can change only while an order is pending or confirmed. Renders as HTTP 422. */
class DeliveryFeeChangeNotAllowed extends HttpException
{
    public function __construct(?string $message = null)
    {
        parent::__construct(422, $message ?? __('order::admin.fee_change_not_allowed'));
    }
}
