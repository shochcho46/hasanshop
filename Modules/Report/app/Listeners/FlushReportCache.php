<?php

namespace Modules\Report\Listeners;

use Modules\Report\Services\ReportService;

/**
 * Invalidates the cached dashboard figures whenever orders or payments change
 * (OrderPlaced, OrderStatusChanged, PaymentRecorded, PaymentRefunded). Expense changes flush it
 * from ExpenseService.
 */
class FlushReportCache
{
    public function __construct(private readonly ReportService $reports) {}

    public function handle(object $event): void
    {
        $this->reports->flushCache();
    }
}
