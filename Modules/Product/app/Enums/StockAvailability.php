<?php

namespace Modules\Product\Enums;

enum StockAvailability: string
{
    case InStock = 'in_stock';
    case LowStock = 'low_stock';
    case OutOfStock = 'out_of_stock';
    case Unlimited = 'unlimited';

    public function label(): string
    {
        return __('product::inventory.availability.'.$this->value);
    }

    public function isPurchasable(): bool
    {
        return $this !== self::OutOfStock;
    }
}
