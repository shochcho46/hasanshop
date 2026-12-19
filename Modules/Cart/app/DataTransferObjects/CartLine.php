<?php

namespace Modules\Cart\DataTransferObjects;

use App\Support\Money;
use Illuminate\Contracts\Support\Arrayable;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Models\Product;

/**
 * One re-priced cart line. Prices come from the product row at read time, never from the client.
 *
 * @implements Arrayable<string, mixed>
 */
final readonly class CartLine implements Arrayable
{
    public function __construct(
        public int $itemId,
        public Product $product,
        public int $quantity,
        public Money $unitRegular,
        public Money $unitSelling,
        public Money $unitDiscount,
        public int $discountPercentage,
        public Money $lineSubtotal,
        public Money $lineDiscount,
        public Money $lineTotal,
        public StockAvailability $availability,
        public int $maxQty,
        public bool $isPurchasable,
        public ?string $issue,
    ) {}

    /**
     * Public payload (no cost price, no internal stock flags beyond what the storefront shows).
     */
    public function toArray(): array
    {
        return [
            'item_id' => $this->itemId,
            'product' => [
                'id' => $this->product->id,
                'name' => $this->product->tr('name'),
                'slug' => $this->product->slug,
                'sku' => $this->product->sku,
                'image' => $this->product->imageUrl('thumb'),
            ],
            'quantity' => $this->quantity,
            'unit_regular_price' => $this->unitRegular->toDecimal(),
            'unit_selling_price' => $this->unitSelling->toDecimal(),
            'unit_discount' => $this->unitDiscount->toDecimal(),
            'discount_percentage' => $this->discountPercentage,
            'line_subtotal' => $this->lineSubtotal->toDecimal(),
            'line_discount' => $this->lineDiscount->toDecimal(),
            'line_total' => $this->lineTotal->toDecimal(),
            'availability' => $this->availability->value,
            'availability_label' => $this->availability->label(),
            'max_qty' => $this->maxQty,
            'is_purchasable' => $this->isPurchasable,
            'issue' => $this->issue,
        ];
    }
}
