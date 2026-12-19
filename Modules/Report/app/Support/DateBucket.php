<?php

namespace Modules\Report\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Groups per-day rows (keyed "Y-m-d", aggregated by the database with the portable DATE()
 * function) into day / week / month / year buckets in PHP, so the same code runs on SQLite and MySQL.
 */
final class DateBucket
{
    public const GRANULARITIES = [
        'day' => 'Daily',
        'week' => 'Weekly',
        'month' => 'Monthly',
        'year' => 'Yearly',
    ];

    /** @return array<string, string> granularity => label in the current language */
    public static function granularities(): array
    {
        $labels = [];
        foreach (array_keys(self::GRANULARITIES) as $granularity) {
            $labels[$granularity] = __('report::reports.granularities.'.$granularity);
        }

        return $labels;
    }

    public static function assertValid(string $granularity): void
    {
        if (! array_key_exists($granularity, self::GRANULARITIES)) {
            throw new InvalidArgumentException("Unknown granularity [{$granularity}].");
        }
    }

    /** Bucket key for a "Y-m-d" day. Weeks start on Monday and are keyed by that Monday. */
    public static function keyFor(string $day, string $granularity): string
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $day);

        return match ($granularity) {
            'day' => $date->format('Y-m-d'),
            'week' => $date->startOfWeek(CarbonInterface::MONDAY)->format('Y-m-d'),
            'month' => $date->format('Y-m'),
            'year' => $date->format('Y'),
            default => throw new InvalidArgumentException("Unknown granularity [{$granularity}]."),
        };
    }

    /**
     * Every bucket in the range, in order, so the series has no gaps.
     *
     * @return array<string, string> key => label
     */
    public static function buckets(DateRange $range, string $granularity): array
    {
        self::assertValid($granularity);

        $buckets = [];
        $cursor = CarbonImmutable::createFromFormat('!Y-m-d', $range->fromDate());
        $end = CarbonImmutable::createFromFormat('!Y-m-d', $range->toDate());

        while ($cursor->lessThanOrEqualTo($end)) {
            $key = self::keyFor($cursor->format('Y-m-d'), $granularity);
            $buckets[$key] ??= self::label($key, $granularity);

            $cursor = match ($granularity) {
                'day' => $cursor->addDay(),
                'week' => $cursor->startOfWeek(CarbonInterface::MONDAY)->addWeek(),
                'month' => $cursor->startOfMonth()->addMonthNoOverflow(),
                'year' => $cursor->startOfYear()->addYear(),
            };
        }

        return $buckets;
    }

    /**
     * Display label of a bucket in the current language (Bangla month names and digits in bn). Pass
     * $locale 'en' to force the machine-friendly English label (the CSV export).
     */
    public static function label(string $key, string $granularity, ?string $locale = null): string
    {
        if ($locale === 'en' || app()->getLocale() !== 'bn') {
            return match ($granularity) {
                'day' => CarbonImmutable::createFromFormat('!Y-m-d', $key)->format('d M'),
                'week' => __('report::reports.week_of', ['date' => CarbonImmutable::createFromFormat('!Y-m-d', $key)->format('d M')], 'en'),
                'month' => CarbonImmutable::createFromFormat('!Y-m', $key)->format('M Y'),
                'year' => $key,
                default => $key,
            };
        }

        return match ($granularity) {
            'day' => localized_date(CarbonImmutable::createFromFormat('!Y-m-d', $key), 'd M'),
            'week' => __('report::reports.week_of', ['date' => localized_date(CarbonImmutable::createFromFormat('!Y-m-d', $key), 'd M')], 'bn'),
            'month' => localized_date(CarbonImmutable::createFromFormat('!Y-m', $key), 'M Y'),
            'year' => bn_digits($key),
            default => $key,
        };
    }
}
