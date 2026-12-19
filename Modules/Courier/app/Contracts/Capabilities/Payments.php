<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** Payouts the courier has made to the merchant. */
interface Payments
{
    public function payments(int $page = 1): CourierReply;

    public function payment(string $id): CourierReply;
}
