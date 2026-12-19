<?php

namespace Modules\Setting\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Setting\Models\Setting;
use Modules\Setting\Services\SettingService;
use Modules\Setting\Support\SettingSchema;

/**
 * Inserts the default value for every known setting that is not stored yet.
 * Idempotent: existing (owner-edited) values are never overwritten.
 */
class SettingsSeeder extends Seeder
{
    public function run(SettingService $settings): void
    {
        $existing = Setting::query()->get(['group', 'key'])
            ->map(fn (Setting $s) => "{$s->group}.{$s->key}")
            ->flip();

        foreach (SettingSchema::all() as $group => $fields) {
            $missing = [];
            foreach ($fields as $key => $field) {
                if (! $existing->has("{$group}.{$key}")) {
                    $missing[$key] = $field['default'];
                }
            }

            if ($missing !== []) {
                $settings->setMany($group, $missing);
            }
        }
    }
}
