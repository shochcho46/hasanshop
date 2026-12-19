<?php

namespace Modules\Payment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Order\Models\Order;
use Modules\Payment\Enums\PaymentRecordStatus;
use Modules\Payment\Models\Payment;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'method' => 'cod',
            'amount' => '500.00',
            'status' => PaymentRecordStatus::Completed,
            'paid_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => PaymentRecordStatus::Pending, 'paid_at' => null]);
    }
}
