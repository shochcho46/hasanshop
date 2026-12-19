<?php

namespace Modules\Report\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Report\Models\Expense;
use Modules\Report\Models\ExpenseCategory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        return [
            'expense_category_id' => ExpenseCategory::factory(),
            'title' => ucfirst(fake()->words(3, true)),
            'amount' => '250.00',
            'expense_date' => now()->toDateString(),
            'description' => null,
            'created_by_admin_id' => null,
        ];
    }
}
