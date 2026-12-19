<?php

namespace Modules\Cart\DataTransferObjects;

use App\Support\Money;
use Illuminate\Contracts\Support\Arrayable;

/**
 * The live-priced state of a cart.
 *
 *   subtotal       = Σ unit regular price × qty
 *   discount_total = subtotal − items_total
 *   items_total    = Σ unit selling price × qty
 *   delivery_fee   = DeliveryQuoter::quote(items_total) (0 for an empty cart)
 *   payable        = items_total + delivery_fee
 *
 * Every amount is a Money internally and a decimal string ("1200.00") in toArray().
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class CartSummary implements Arrayable
{
    /**
     * @param  list<CartLine>  $lines
     * @param  list<string>  $notices  messages about lines that were dropped or need attention
     */
    public function __construct(
        public ?string $token,
        public array $lines,
        public Money $subtotal,
        public Money $discountTotal,
        public Money $itemsTotal,
        public Money $deliveryFee,
        public Money $payable,
        public array $notices = [],
    ) {}

    public static function empty(?string $token = null, array $notices = []): self
    {
        $zero = Money::zero();

        return new self($token, [], $zero, $zero, $zero, $zero, $zero, $notices);
    }

    /** Total number of units (the cart badge). */
    public function count(): int
    {
        return array_sum(array_map(fn (CartLine $line) => $line->quantity, $this->lines));
    }

    public function isEmpty(): bool
    {
        return $this->lines === [];
    }

    /** True when every line can be bought as-is (checkout still re-validates under lock). */
    public function canCheckout(): bool
    {
        if ($this->isEmpty()) {
            return false;
        }

        foreach ($this->lines as $line) {
            if (! $line->isPurchasable) {
                return false;
            }
        }

        return true;
    }

    public function toArray(): array
    {
        return [
            'token' => $this->token,
            'items' => array_map(fn (CartLine $line) => $line->toArray(), $this->lines),
            'count' => $this->count(),
            'lines_count' => count($this->lines),
            'subtotal' => $this->subtotal->toDecimal(),
            'discount_total' => $this->discountTotal->toDecimal(),
            'items_total' => $this->itemsTotal->toDecimal(),
            'delivery_fee' => $this->deliveryFee->toDecimal(),
            'payable' => $this->payable->toDecimal(),
            'can_checkout' => $this->canCheckout(),
            'notices' => $this->notices,
        ];
    }
}
