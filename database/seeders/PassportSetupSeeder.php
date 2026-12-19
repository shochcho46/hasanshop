<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Laravel\Passport\ClientRepository;

/**
 * Ensures a Passport personal access client exists for the "users" provider (customer API tokens).
 * Idempotent: does nothing when an active personal access client already exists.
 * Encryption keys are NOT generated here; run `php artisan passport:keys` once per environment.
 */
class PassportSetupSeeder extends Seeder
{
    public function run(): void
    {
        $clients = app(ClientRepository::class);
        $provider = config('auth.guards.api.provider', 'users');

        try {
            $clients->personalAccessClient($provider);

            return;
        } catch (\RuntimeException) {
            // none yet: create below
        }

        $clients->createPersonalAccessGrantClient(config('app.name').' Personal Access Client', $provider);

        $this->command?->info("Passport personal access client created for provider [{$provider}].");
    }
}
