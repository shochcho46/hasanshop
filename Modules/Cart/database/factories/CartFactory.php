<?php

namespace Modules\Cart\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Cart\Models\Cart;

class CartFactory extends Factory
{
    protected $model = Cart::class;

    public function definition(): array
    {
        return [
            'token' => Str::random(40),
            'user_id' => null,
            'expires_at' => now()->addDays(Cart::GUEST_LIFETIME_DAYS),
        ];
    }

    public function forUser(?User $user = null): static
    {
        return $this->state(fn () => ['user_id' => $user?->id ?? User::factory()]);
    }
}
