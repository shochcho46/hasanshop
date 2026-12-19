<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** Ask the courier to send a rider to collect parcels. */
interface Pickups
{
    /** @param  array<string, string>  $data */
    public function createPickup(array $data): CourierReply;
}
