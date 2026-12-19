<?php

namespace Modules\Order\Exceptions;

use Illuminate\Validation\ValidationException;

/**
 * Checkout could not reserve stock for one or more products. A ValidationException (422) whose
 * "items" error lists every product affected; $products carries the details.
 */
class OrderStockException extends ValidationException
{
    /** @var list<array{product_id: int, name: string, requested: int, available: int}> */
    public array $products = [];

    /**
     * @param  list<array{product_id: int, name: string, requested: int, available: int}>  $products
     */
    public static function forProducts(array $products): self
    {
        $messages = array_map(
            fn (array $p) => $p['available'] > 0
                ? __('order::checkout.stock_left', ['available' => bn_digits($p['available']), 'name' => $p['name'], 'requested' => bn_digits($p['requested'])])
                : __('order::checkout.stock_out', ['name' => $p['name']]),
            $products,
        );

        /** @var self $exception */
        $exception = static::withMessages(['items' => $messages]);
        $exception->products = $products;

        return $exception;
    }
}
