<?php

namespace Modules\Courier\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Models\CourierShipment;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

/**
 * Test shipments. Real shipments are created only by ShipmentService.
 *
 * @extends Factory<CourierShipment>
 */
class CourierShipmentFactory extends Factory
{
    protected $model = CourierShipment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->status(OrderStatus::Confirmed),
            'provider' => CourierShipment::STEADFAST,
            'consignment_id' => null,
            'tracking_code' => null,
            'invoice' => fn (array $attributes) => Order::find($attributes['order_id'])?->order_number ?? 'ORD-TEST',
            'status' => ShipmentStatus::Failed,
            'courier_status' => null,
            'cod_amount' => '1080.00',
            'attempts' => 1,
        ];
    }

    public function booked(?string $courierStatus = 'in_review'): static
    {
        return $this->state(fn () => [
            'status' => ShipmentStatus::Booked,
            'consignment_id' => (string) fake()->unique()->numberBetween(1000000, 9999999),
            'tracking_code' => strtoupper(fake()->unique()->bothify('??########')),
            'courier_status' => $courierStatus,
            'booked_at' => now(),
            'last_error' => null,
        ]);
    }

    public function forOrder(Order $order): static
    {
        return $this->state(fn () => ['order_id' => $order->id, 'invoice' => $order->order_number]);
    }
}
