<?php

namespace Modules\Product\Services;

use App\Support\Money;
use Modules\Product\Models\Product;

/**
 * Pure pricing rules (CLAUDE.md §6). No database access, no float arithmetic.
 *
 * discount_amount     = regular_price − selling_price (never below zero)
 * discount_percentage = round(discount_amount / regular_price × 100), half-up integer
 */
class PricingService
{
    public function discountAmount(Product $product): Money
    {
        return $this->discountFor($product->regular_price, $product->selling_price);
    }

    public function discountPercentage(Product $product): int
    {
        return $this->percentageFor($product->regular_price, $product->selling_price);
    }

    public function hasDiscount(Product $product): bool
    {
        return $this->discountAmount($product)->isPositive();
    }

    /**
     * @return array{regular: string, selling: string, discount_amount: string, discount_percentage: int, has_discount: bool}
     */
    public function priceBreakdown(Product $product): array
    {
        return $this->breakdown($product->regular_price, $product->selling_price);
    }

    /**
     * Same as priceBreakdown() for raw values (decimal strings, ints or Money), e.g. for order snapshots
     * or the admin discount preview.
     *
     * @return array{regular: string, selling: string, discount_amount: string, discount_percentage: int, has_discount: bool}
     */
    public function breakdown(mixed $regular, mixed $selling): array
    {
        $discount = $this->discountFor($regular, $selling);

        return [
            'regular' => Money::from($regular)->toDecimal(),
            'selling' => Money::from($selling)->toDecimal(),
            'discount_amount' => $discount->toDecimal(),
            'discount_percentage' => $this->percentageFor($regular, $selling),
            'has_discount' => $discount->isPositive(),
        ];
    }

    public function discountFor(mixed $regular, mixed $selling): Money
    {
        $diff = Money::from($regular)->subtract(Money::from($selling));

        return $diff->isPositive() ? $diff : Money::zero();
    }

    public function percentageFor(mixed $regular, mixed $selling): int
    {
        $regularMoney = Money::from($regular);

        if (! $regularMoney->isPositive()) {
            return 0;
        }

        return $this->discountFor($regular, $selling)->percentageOf($regularMoney);
    }
}
