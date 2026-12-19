<?php

namespace Modules\User\Database\Factories;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\User\Models\CustomerAddress;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    protected $model = CustomerAddress::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(CustomerAddress::LABELS),
            'recipient_name' => fake()->name(),
            'phone' => UserFactory::bdPhone(),
            'address_line' => fake()->streetAddress(),
            'area' => fake()->optional()->citySuffix(),
            'city' => fake()->randomElement(['Dhaka', 'Chattogram', 'Sylhet', 'Khulna', 'Rajshahi']),
            'zone' => fake()->randomElement(array_keys(CustomerAddress::ZONES)),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}
