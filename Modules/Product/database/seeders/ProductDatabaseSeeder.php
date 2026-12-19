<?php

namespace Modules\Product\Database\Seeders;

use Illuminate\Database\Seeder;

class ProductDatabaseSeeder extends Seeder
{
    /**
     * Demo catalog only on local environments. Elsewhere, call CatalogSeeder explicitly.
     */
    public function run(): void
    {
        if (app()->isLocal()) {
            $this->call(CatalogSeeder::class);
        }
    }
}
