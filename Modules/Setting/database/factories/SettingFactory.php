<?php

namespace Modules\Setting\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Setting\Models\Setting;

/**
 * @extends Factory<Setting>
 */
class SettingFactory extends Factory
{
    protected $model = Setting::class;

    public function definition(): array
    {
        return [
            'group' => 'general',
            'key' => $this->faker->unique()->lexify('custom_????????'),
            'value' => $this->faker->words(2, true),
            'type' => 'string',
            'is_encrypted' => false,
        ];
    }
}
