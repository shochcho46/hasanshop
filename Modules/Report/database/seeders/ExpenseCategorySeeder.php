<?php

namespace Modules\Report\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The default expense categories (SPEC P11). Inserts only the missing ones; never renames or
 * re-flags a category the owner has edited. Also run by the create_expense_categories migration.
 */
class ExpenseCategorySeeder extends Seeder
{
    /** slug => [name, is_delivery_expense] */
    public const DEFAULTS = [
        'packaging' => ['Packaging', false],
        'marketing' => ['Marketing', false],
        'office' => ['Office', false],
        'courier' => ['Courier', true],
        'other' => ['Other', false],
    ];

    public function run(): void
    {
        self::seedDefaults();
    }

    public static function seedDefaults(): void
    {
        $now = now();

        foreach (self::DEFAULTS as $slug => [$name, $isDelivery]) {
            if (DB::table('expense_categories')->where('slug', $slug)->exists()) {
                continue;
            }

            DB::table('expense_categories')->insert([
                'name' => $name,
                'slug' => $slug,
                'is_delivery_expense' => $isDelivery,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
