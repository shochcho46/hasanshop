<?php

namespace Modules\Order\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;

/**
 * Test/demo orders. Real orders are created only by CheckoutService (snapshots, stock, numbering).
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        static $sequence = 0;
        $sequence++;

        return [
            'order_number' => 'ORD-'.now()->format('Ym').'-'.str_pad((string) (90000 + $sequence), 5, '0', STR_PAD_LEFT),
            'tracking_token' => Str::random(40),
            'idempotency_key' => null,
            'customer_id' => null,
            'customer_name' => fake()->name(),
            'customer_phone' => '017'.fake()->numerify('########'),
            'customer_address' => fake()->streetAddress().', Dhaka',
            'delivery_zone' => null,
            'subtotal' => '1000.00',
            'discount_total' => '0.00',
            'items_total' => '1000.00',
            'delivery_fee' => '80.00',
            'grand_total' => '1080.00',
            'payment_method' => 'cod',
            'payment_status' => PaymentStatus::Unpaid,
            'paid_amount' => '0.00',
            'status' => OrderStatus::Pending,
        ];
    }

    public function forCustomer(User $user): static
    {
        return $this->state(fn () => [
            'customer_id' => $user->id,
            'customer_name' => $user->name,
            'customer_phone' => $user->phone ?: '01712345678',
        ]);
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(function () use ($status) {
            $state = ['status' => $status];
            if ($column = $status->timestampColumn()) {
                $state[$column] = now();
            }

            return $state;
        });
    }

    public function phone(string $phone): static
    {
        return $this->state(fn () => ['customer_phone' => $phone]);
    }
}
