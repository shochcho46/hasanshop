<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** Dashboard figures: parcels per state, the parcels in one state, outcome stats for a date range. */
interface AccountReports
{
    public function parcelStates(): CourierReply;

    public function parcelsInState(string $state, int $page = 1): CourierReply;

    /** @param  string  $from  Y-m-d  @param  string  $to  Y-m-d */
    public function stats(string $from, string $to): CourierReply;
}
