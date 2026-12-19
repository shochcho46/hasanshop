<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** The courier can report what it currently owes the merchant. */
interface HasBalance
{
    public function balanceReply(): CourierReply;
}
