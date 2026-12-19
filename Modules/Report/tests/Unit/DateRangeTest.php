<?php

namespace Modules\Report\Tests\Unit;

use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Modules\Report\Support\DateBucket;
use Modules\Report\Support\DateRange;
use Tests\TestCase;

class DateRangeTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_presets(): void
    {
        config(['app.timezone' => 'Asia/Dhaka']);
        Carbon::setTestNow(Carbon::parse('2026-12-17 22:15:00', 'Asia/Dhaka')); // a Thursday

        $today = DateRange::fromPreset('today');
        $this->assertSame(['2026-12-17 00:00:00', '2026-12-17 23:59:59'], [$today->fromString(), $today->toString()]);

        $week = DateRange::fromPreset('week');
        $this->assertSame(['2026-12-14', '2026-12-20'], [$week->fromDate(), $week->toDate()]);

        $month = DateRange::fromPreset('month');
        $this->assertSame(['2026-12-01', '2026-12-31'], [$month->fromDate(), $month->toDate()]);
        $this->assertSame('month', $month->preset);

        $year = DateRange::fromPreset('year');
        $this->assertSame(['2026-01-01', '2026-12-31'], [$year->fromDate(), $year->toDate()]);

        $custom = DateRange::fromPreset('custom', '2026-02-01', '2026-02-28');
        $this->assertSame(['2026-02-01 00:00:00', '2026-02-28 23:59:59'], [$custom->fromString(), $custom->toString()]);
        $this->assertSame(28, $custom->days());

        $this->assertSame('month', DateRange::fromPreset('custom')->preset); // custom without dates → this month
        $this->assertSame(30, DateRange::lastDays(30)->days());
        $this->assertSame('2026-11-18', DateRange::lastDays(30)->fromDate());
    }

    public function test_start_after_end_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        DateRange::between('2026-12-02', '2026-12-01');
    }

    public function test_suggested_granularity(): void
    {
        $this->assertSame('day', DateRange::between('2026-01-01', '2026-01-31')->suggestedGranularity());
        $this->assertSame('week', DateRange::between('2026-01-01', '2026-03-31')->suggestedGranularity());
        $this->assertSame('month', DateRange::between('2026-01-01', '2026-12-31')->suggestedGranularity());
        $this->assertSame('year', DateRange::between('2020-01-01', '2026-12-31')->suggestedGranularity());
    }

    public function test_buckets(): void
    {
        $range = DateRange::between('2026-12-28', '2027-01-06');

        $this->assertCount(10, DateBucket::buckets($range, 'day'));
        $this->assertSame(['2026-12-28', '2027-01-04'], array_keys(DateBucket::buckets($range, 'week')));
        $this->assertSame(['2026-12', '2027-01'], array_keys(DateBucket::buckets($range, 'month')));
        $this->assertSame(['2026', '2027'], array_map('strval', array_keys(DateBucket::buckets($range, 'year'))));
        $this->assertSame('2026-12-28', DateBucket::keyFor('2027-01-03', 'week')); // Sunday belongs to the Monday week
        $this->assertSame('Dec 2026', DateBucket::label('2026-12', 'month'));

        $this->expectException(InvalidArgumentException::class);
        DateBucket::buckets($range, 'hour');
    }
}
