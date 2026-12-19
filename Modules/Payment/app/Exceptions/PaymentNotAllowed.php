<?php

namespace Modules\Payment\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/** The order is not in a state that allows this payment action (HTTP 422). */
class PaymentNotAllowed extends HttpException
{
    public function __construct(string $message = '')
    {
        parent::__construct(422, $message !== '' ? $message : __('payment::payment.messages.not_allowed'));
    }
}
