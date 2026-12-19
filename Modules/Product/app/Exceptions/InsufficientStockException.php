<?php

namespace Modules\Product\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        public readonly int $productId,
        public readonly int $requested,
        public readonly int $available,
        string $productName = '',
    ) {
        $numbers = ['requested' => localized_number($requested), 'available' => localized_number($available)];

        parent::__construct($productName !== ''
            ? __('product::inventory.insufficient', ['name' => $productName] + $numbers)
            : __('product::inventory.insufficient_id', ['id' => $productId] + $numbers));
    }
}
