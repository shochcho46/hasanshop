<?php

namespace Modules\Courier\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Courier\Models\CourierAccount;

/** @extends Factory<CourierAccount> */
class CourierAccountFactory extends Factory
{
    protected $model = CourierAccount::class;

    public function definition(): array
    {
        return [
            'driver' => CourierAccount::DRIVER_STEADFAST,
            'name' => 'Steadfast '.fake()->unique()->word(),
            'credentials' => ['api_key' => 'acc-api-'.fake()->unique()->bothify('########'), 'secret_key' => 'acc-secret-'.fake()->unique()->bothify('########')],
            'base_url' => null,
            'webhook_token' => 'acc-webhook-'.fake()->unique()->bothify('################'),
            'is_active' => true,
            'is_default' => false,
            'settings' => null,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
