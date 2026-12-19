<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** Reference data and a credential-free reachability check. */
interface Lookups
{
    /** Reachability only: needs no API keys. */
    public function ping(): CourierReply;

    /** Delivery areas (for Steadfast: every thana with its district). */
    public function policeStations(): CourierReply;
}
