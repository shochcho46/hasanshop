<?php

namespace Modules\Report\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Report\Models\ExpenseCategory;

/**
 * @extends Factory<ExpenseCategory>
 */
class ExpenseCategoryFactory extends Factory
{
    protected $model = ExpenseCategory::class;

    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'is_delivery_expense' => false,
            'is_active' => true,
        ];
    }

    public function delivery(): static
    {
        return $this->state(fn () => ['is_delivery_expense' => true]);
    }
}
