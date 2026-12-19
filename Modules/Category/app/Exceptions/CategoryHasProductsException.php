<?php

namespace Modules\Category\Exceptions;

use RuntimeException;

/**
 * Thrown when a category that still has products is deleted without a reassignment target.
 */
class CategoryHasProductsException extends RuntimeException
{
    public function __construct(public readonly int $productCount, string $message = '')
    {
        parent::__construct($message ?: __('category::admin.has_products', ['count' => localized_number($productCount)]));
    }
}
