<?php

namespace Modules\Courier\Console;

use Illuminate\Console\Command;
use Modules\Courier\Jobs\SyncCourierStatusJob;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Services\CourierManager;

/** Scheduled every 30 minutes: queue a status check for booked shipments that are not final. */
class SyncCourierStatusesCommand extends Command
{
    protected $signature = 'courier:sync
        {--now : Check the statuses in this process instead of queueing jobs}
        {--limit=200 : The most shipments to check in one run}';

    protected $description = 'Sync courier delivery statuses for booked shipments that are not final';

    public function handle(CourierManager $couriers): int
    {
        // Every driver with at least one usable account (or legacy Settings credentials).
        $drivers = array_values(array_filter(array_keys($couriers->all()), function (string $driver) use ($couriers) {
            $ready = $couriers->isReady($driver);

            if (! $ready) {
                $this->components->warn("{$couriers->provider($driver)->label()} is not enabled or not configured; nothing to sync.");
            }

            return $ready;
        }));

        if ($drivers === []) {
            return self::SUCCESS;
        }

        $ids = CourierShipment::query()
            ->whereIn('provider', $drivers)
            ->dueForSync(25)
            ->orderByRaw('last_synced_at IS NOT NULL')
            ->orderBy('last_synced_at')
            ->limit(max(1, (int) $this->option('limit')))
            ->pluck('id');

        foreach ($ids as $id) {
            $this->option('now')
                ? SyncCourierStatusJob::dispatchSync($id)
                : SyncCourierStatusJob::dispatch($id);
        }

        $this->components->info(sprintf('%d shipment(s) %s for a status check.', $ids->count(), $this->option('now') ? 'checked' : 'queued'));

        return self::SUCCESS;
    }
}
