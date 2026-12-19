<?php

namespace Modules\Order\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * ORD-YYYYMM-##### numbers, sequential per month. The month's counter row in order_number_sequences is
 * locked (SELECT ... FOR UPDATE on MySQL; SQLite serialises writers) while the next number is taken, so
 * concurrent checkouts never get the same number. Call it inside the checkout transaction: a rolled-back
 * checkout also rolls back the counter.
 */
class OrderNumberGenerator
{
    public const PREFIX = 'ORD';

    public function next(?CarbonInterface $at = null): string
    {
        $period = ($at ?? now())->format('Ym');

        return DB::transaction(function () use ($period) {
            $table = DB::table('order_number_sequences');

            $row = (clone $table)->where('period', $period)->lockForUpdate()->first();

            if ($row === null) {
                // insertOrIgnore: a concurrent request may have created the row first.
                (clone $table)->insertOrIgnore(['period' => $period, 'last_number' => 0]);
                $row = (clone $table)->where('period', $period)->lockForUpdate()->first();
            }

            $number = (int) $row->last_number + 1;

            (clone $table)->where('period', $period)->update(['last_number' => $number]);

            return $this->format($period, $number);
        });
    }

    public function format(string $period, int $number): string
    {
        return sprintf('%s-%s-%05d', self::PREFIX, $period, $number);
    }

    public static function pattern(): string
    {
        return '/^'.self::PREFIX.'-\d{6}-\d{5,}$/';
    }
}
