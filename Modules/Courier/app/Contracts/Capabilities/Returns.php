<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** Ask for a parcel to be brought back before it is delivered, and list those requests. */
interface Returns
{
    /** @param  array<string, string>  $data  one of consignment_id / invoice / tracking_code, plus reason */
    public function createReturn(array $data): CourierReply;

    public function returnRequests(int $page = 1): CourierReply;

    public function returnRequest(string $id): CourierReply;
}
