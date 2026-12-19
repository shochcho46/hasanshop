<?php

namespace Modules\Courier\Contracts\Capabilities;

use Modules\Courier\Support\CourierReply;

/** The courier can book many parcels in one request. */
interface BulkBooking
{
    /** Largest number of parcels per request. */
    public function bulkLimit(): int;

    /**
     * @param  list<array{invoice: string, recipient_name: string, recipient_phone: string, recipient_address: string, cod_amount: string, note: ?string}>  $items
     */
    public function bulkBook(array $items): CourierReply;
}
