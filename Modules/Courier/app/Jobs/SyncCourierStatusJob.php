<?php

namespace Modules\Courier\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\ShipmentService;

/** Polls the courier for one shipment's status and applies it (StatusMapper). */
class SyncCourierStatusJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public readonly int $shipmentId) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping("courier-sync:{$this->shipmentId}"))->expireAfter(120)->dontRelease()];
    }

    public function handle(ShipmentService $shipments): void
    {
        $shipment = CourierShipment::query()->find($this->shipmentId);

        if ($shipment === null || $shipment->isCourierFinal()) {
            return;
        }

        try {
            $result = $shipments->syncStatus($shipment);
        } catch (CourierException $e) {
            Log::info('Courier status sync skipped.', ['shipment_id' => $this->shipmentId, 'reason' => $e->getMessage()]);

            return;
        }

        if (! $result->successful) {
            Log::warning('Courier status sync failed.', ['shipment_id' => $this->shipmentId, 'error' => $result->error]);
        }
    }
}
