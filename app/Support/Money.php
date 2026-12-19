<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use JsonSerializable;
use Stringable;

/**
 * Immutable BDT money value backed by integer paisa (1 taka = 100 paisa).
 *
 * Never construct from floats: pass decimal strings ("1200.50") or integers (whole taka).
 */
final class Money implements JsonSerializable, Stringable
{
    private function __construct(private readonly int $paisa) {}

    /**
     * Create from a decimal string ("1200", "1200.5", "-3.25"), an integer amount of whole taka,
     * or another Money instance.
     *
     * @throws InvalidArgumentException on float input, other types, or malformed strings
     */
    public static function of(mixed $amount): self
    {
        if ($amount instanceof self) {
            return $amount;
        }

        if (is_float($amount)) {
            throw new InvalidArgumentException('Money cannot be created from a float. Pass a decimal string instead.');
        }

        if (is_int($amount)) {
            return new self(self::safeMultiply($amount, 100));
        }

        if (! is_string($amount)) {
            throw new InvalidArgumentException('Unsupported money amount type ['.get_debug_type($amount).'].');
        }

        $value = trim($amount);

        if (! preg_match('/^([+-])?(\d+)(?:\.(\d{1,2}))?$/', $value, $m)) {
            throw new InvalidArgumentException("Invalid money amount [{$amount}]. Use a decimal string with at most 2 decimals.");
        }

        $sign = ($m[1] ?? '') === '-' ? -1 : 1;
        $whole = ltrim($m[2], '0') ?: '0';
        $fraction = str_pad($m[3] ?? '0', 2, '0');

        if (strlen($whole) > 16) {
            throw new InvalidArgumentException("Money amount [{$amount}] is too large.");
        }

        return new self($sign * self::safeAdd(self::safeMultiply((int) $whole, 100), (int) $fraction));
    }

    /**
     * Lenient factory for nullable DB values: null or '' becomes zero, everything else goes through of().
     */
    public static function from(mixed $amount): self
    {
        if ($amount === null || $amount === '') {
            return self::zero();
        }

        return self::of($amount);
    }

    public static function ofPaisa(int $paisa): self
    {
        return new self($paisa);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function add(mixed $other): self
    {
        return new self(self::safeAdd($this->paisa, self::of($other)->paisa));
    }

    public function subtract(mixed $other): self
    {
        return new self(self::safeAdd($this->paisa, -self::of($other)->paisa));
    }

    public function multiply(int $factor): self
    {
        return new self(self::safeMultiply($this->paisa, $factor));
    }

    /**
     * What percentage of $base this amount is, as an integer rounded half-up.
     * Example: Money::of('200')->percentageOf(Money::of('1200')) === 17.
     */
    public function percentageOf(self $base): int
    {
        if ($base->paisa === 0) {
            return 0;
        }

        $numerator = abs($this->paisa) * 100;
        $denominator = abs($base->paisa);
        $result = intdiv($numerator * 2 + $denominator, $denominator * 2);

        return ($this->paisa < 0) !== ($base->paisa < 0) ? -$result : $result;
    }

    public function isZero(): bool
    {
        return $this->paisa === 0;
    }

    public function isNegative(): bool
    {
        return $this->paisa < 0;
    }

    public function isPositive(): bool
    {
        return $this->paisa > 0;
    }

    public function greaterThan(mixed $other): bool
    {
        return $this->paisa > self::of($other)->paisa;
    }

    public function greaterThanOrEqual(mixed $other): bool
    {
        return $this->paisa >= self::of($other)->paisa;
    }

    public function lessThan(mixed $other): bool
    {
        return $this->paisa < self::of($other)->paisa;
    }

    public function lessThanOrEqual(mixed $other): bool
    {
        return $this->paisa <= self::of($other)->paisa;
    }

    public function equals(mixed $other): bool
    {
        return $this->paisa === self::of($other)->paisa;
    }

    public function max(mixed $other): self
    {
        $other = self::of($other);

        return $this->paisa >= $other->paisa ? $this : $other;
    }

    public function min(mixed $other): self
    {
        $other = self::of($other);

        return $this->paisa <= $other->paisa ? $this : $other;
    }

    public function toPaisa(): int
    {
        return $this->paisa;
    }

    /** Decimal string suitable for decimal(12,2) columns, e.g. "1200.00". */
    public function toDecimal(): string
    {
        $abs = abs($this->paisa);

        return ($this->paisa < 0 ? '-' : '').intdiv($abs, 100).'.'.str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
    }

    /** Display format: "৳1,200" (decimals only when non-zero, e.g. "৳1,200.50"). */
    public function format(string $symbol = '৳'): string
    {
        $abs = abs($this->paisa);
        $whole = number_format(intdiv($abs, 100));
        $fraction = $abs % 100;

        return ($this->paisa < 0 ? '-' : '').$symbol.$whole.($fraction > 0 ? '.'.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT) : '');
    }

    public function jsonSerialize(): string
    {
        return $this->toDecimal();
    }

    public function __toString(): string
    {
        return $this->toDecimal();
    }

    private static function safeAdd(int $a, int $b): int
    {
        $result = $a + $b;

        if (! is_int($result)) {
            throw new InvalidArgumentException('Money overflow.');
        }

        return $result;
    }

    private static function safeMultiply(int $a, int $b): int
    {
        $result = $a * $b;

        if (! is_int($result)) {
            throw new InvalidArgumentException('Money overflow.');
        }

        return $result;
    }
}
