<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

/**
 * Creates the default SuperAdmin account (admin@hasanshop.test / "password") only if it does not exist.
 * Change the password after the first login.
 */
class AdminSeeder extends Seeder
{
    public const EMAIL = 'admin@hasanshop.test';

    public function run(): void
    {
        $this->call(PermissionSeeder::class);

        $admin = Admin::where('email', self::EMAIL)->first();

        if (! $admin) {
            $admin = Admin::create([
                'name' => 'Super Admin',
                'email' => self::EMAIL,
                'phone' => $this->availablePhone(),
                'password' => 'password',
                'status' => 1,
            ]);
        }

        if (! $admin->hasRole('SuperAdmin')) {
            $admin->assignRole('SuperAdmin');
        }
    }

    /** admins.phone is unique and required: pick a placeholder that is not taken yet. */
    private function availablePhone(): string
    {
        $phone = '01700000000';

        while (Admin::where('phone', $phone)->exists()) {
            $phone = '0170'.str_pad((string) random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
        }

        return $phone;
    }
}
