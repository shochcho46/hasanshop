<?php

namespace Modules\Report\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * An inclusive reporting period in the store timezone (config('app.timezone'), which the Setting
 * module sets from general.timezone at boot). Timestamps are stored in that same timezone, so the
 * bounds are compared as local "Y-m-d H:i:s" strings.
 */
final class DateRange
{
    public const PRESETS = [
        'today' => 'Today',
        'week' => 'This week',
        'month' => 'This month',
        'year' => 'This year',
        'custom' => 'Custom',
    ];

    /** @return array<string, string> preset => label in the current language */
    public static function presets(): array
    {
        $presets = [];
        foreach (array_keys(self::PRESETS) as $preset) {
            $presets[$preset] = __('report::reports.presets.'.$preset);
        }

        return $presets;
    }

    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    private function __construct(CarbonInterface $from, CarbonInterface $to, public readonly string $preset = 'custom')
    {
        $tz = self::timezone();
        $from = CarbonImmutable::parse($from->format('Y-m-d H:i:s'), $tz)->startOfDay();
        $to = CarbonImmutable::parse($to->format('Y-m-d H:i:s'), $tz)->endOfDay()->startOfSecond();

        if ($from->greaterThan($to)) {
            throw new InvalidArgumentException('The start of a date range must not be after its end.');
        }

        $this->from = $from;
        $this->to = $to;
    }

    public static function between(CarbonInterface|string $from, CarbonInterface|string $to): self
    {
        return new self(self::parse($from), self::parse($to));
    }

    public static function today(): self
    {
        $now = self::now();

        return new self($now, $now, 'today');
    }

    /** Monday to Sunday of the current week. */
    public static function thisWeek(): self
    {
        $now = self::now();

        return new self($now->startOfWeek(CarbonInterface::MONDAY), $now->endOfWeek(CarbonInterface::SUNDAY), 'week');
    }

    public static function thisMonth(): self
    {
        $now = self::now();

        return new self($now->startOfMonth(), $now->endOfMonth(), 'month');
    }

    public static function thisYear(): self
    {
        $now = self::now();

        return new self($now->startOfYear(), $now->endOfYear(), 'year');
    }

    public static function month(int $year, int $month): self
    {
        $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, self::timezone());

        return new self($start, $start->endOfMonth());
    }

    /** The last $days days, ending today (inclusive). */
    public static function lastDays(int $days): self
    {
        $now = self::now();

        return new self($now->subDays(max(1, $days) - 1), $now);
    }

    /** Build from a preset name; "custom" needs both dates (Y-m-d). Unknown presets fall back to this month. */
    public static function fromPreset(?string $preset, ?string $from = null, ?string $to = null): self
    {
        return match ($preset) {
            'today' => self::today(),
            'week' => self::thisWeek(),
            'year' => self::thisYear(),
            'custom' => ($from && $to) ? self::between($from, $to) : self::thisMonth(),
            default => self::thisMonth(),
        };
    }

    /** Lower bound for SQL bindings. */
    public function fromString(): string
    {
        return $this->from->format('Y-m-d H:i:s');
    }

    /** Upper bound for SQL bindings (23:59:59 of the last day). */
    public function toString(): string
    {
        return $this->to->format('Y-m-d H:i:s');
    }

    public function fromDate(): string
    {
        return $this->from->toDateString();
    }

    public function toDate(): string
    {
        return $this->to->toDateString();
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to->startOfDay()) + 1;
    }

    /** day for up to a month, week up to ~4 months, month up to 2 years, then year. */
    public function suggestedGranularity(): string
    {
        $days = $this->days();

        return match (true) {
            $days <= 31 => 'day',
            $days <= 120 => 'week',
            $days <= 731 => 'month',
            default => 'year',
        };
    }

    public function label(): string
    {
        if ($this->fromDate() === $this->toDate()) {
            return localized_date($this->from);
        }

        return localized_date($this->from).' – '.localized_date($this->to);
    }

    /** Stable cache-key fragment. */
    public function key(): string
    {
        return $this->fromDate().'_'.$this->toDate();
    }

    public static function timezone(): string
    {
        return (string) config('app.timezone', 'UTC');
    }

    private static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::timezone());
    }

    private static function parse(CarbonInterface|string $value): CarbonInterface
    {
        return $value instanceof CarbonInterface ? $value : CarbonImmutable::parse($value, self::timezone());
    }
}
