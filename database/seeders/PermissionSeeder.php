<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds every admin permission (CLAUDE.md §4) plus the SuperAdmin and Manager roles. Idempotent.
 */
class PermissionSeeder extends Seeder
{
    public const GUARD = 'admin';

    public const PERMISSIONS = [
        'dashboard.view',
        'products.view', 'products.create', 'products.edit', 'products.delete',
        'categories.view', 'categories.create', 'categories.edit', 'categories.delete',
        'inventory.view', 'inventory.adjust',
        'orders.view', 'orders.update', 'orders.cancel', 'orders.export',
        'customers.view',
        'courier.view', 'courier.book', 'courier.sync',
        'payments.view', 'payments.collect',
        'expenses.view', 'expenses.create', 'expenses.edit', 'expenses.delete',
        'reports.view', 'reports.export',
        'settings.view', 'settings.edit',
        'roles.manage',
    ];

    /** Permissions the Manager role does NOT get. */
    public const MANAGER_EXCLUDED = ['roles.manage', 'settings.edit'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, self::GUARD);
        }

        $superAdmin = Role::findOrCreate('SuperAdmin', self::GUARD);
        // SuperAdmin bypasses checks through Gate::before; it also holds every permission explicitly
        // so @can and permission middleware behave the same even if the bypass is ever removed.
        $superAdmin->syncPermissions(self::PERMISSIONS);

        $manager = Role::findOrCreate('Manager', self::GUARD);
        $manager->syncPermissions(array_values(array_diff(self::PERMISSIONS, self::MANAGER_EXCLUDED)));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
