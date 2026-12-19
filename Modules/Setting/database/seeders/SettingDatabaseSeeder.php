<?php

namespace Modules\Setting\Database\Seeders;

use Illuminate\Database\Seeder;

class SettingDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([SettingsSeeder::class]);
    }
}
