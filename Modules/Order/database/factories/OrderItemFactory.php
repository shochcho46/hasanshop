<?php

namespace Modules\Order\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderItem;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => null,
            'product_name' => fake()->words(3, true),
            'sku' => null,
            'unit_regular_price' => '500.00',
            'unit_price' => '500.00',
            'unit_discount' => '0.00',
            'unit_cost' => '300.00',
            'quantity' => 2,
            'line_subtotal' => '1000.00',
            'line_discount' => '0.00',
            'line_total' => '1000.00',
            'line_cost' => '600.00',
        ];
    }
}
