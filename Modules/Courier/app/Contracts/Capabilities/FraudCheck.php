<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** A customer's delivery record across merchants. */
interface FraudCheck
{
    public function fraudCheck(string $phone): CourierReply;
}
