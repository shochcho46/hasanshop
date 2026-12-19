<?php

namespace Tests\Feature\Foundation;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_admin_without_permission_gets_403_on_role_routes(): void
    {
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin.roleIndex'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.permissionIndex'))->assertForbidden();
        $this->actingAs($admin, 'admin')->post(route('admin.roleStore'), ['name' => 'hacker'])->assertForbidden();
        $this->assertDatabaseMissing('roles', ['name' => 'hacker']);
    }

    public function test_manager_role_cannot_manage_roles(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('Manager');

        $this->actingAs($admin, 'admin')->get(route('admin.roleIndex'))->assertForbidden();
    }

    public function test_super_admin_passes_role_routes(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');

        $this->actingAs($admin, 'admin')->get(route('admin.roleIndex'))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.permissionIndex'))->assertOk();
    }

    public function test_admin_with_roles_manage_permission_passes(): void
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo('roles.manage');

        $this->actingAs($admin, 'admin')->get(route('admin.roleIndex'))->assertOk();
    }

    public function test_guest_is_redirected_from_role_routes(): void
    {
        $this->get(route('admin.roleIndex'))->assertRedirect(route('adminLogin'));
    }

    public function test_roles_and_permissions_are_created_on_admin_guard(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.roleStore'), ['name' => 'packer'])
            ->assertRedirect(route('admin.roleIndex'));
        $this->actingAs($admin, 'admin')
            ->post(route('admin.permissionStore'), ['name' => 'labels.print'])
            ->assertRedirect(route('admin.permissionIndex'));

        $this->assertDatabaseHas('roles', ['name' => 'packer', 'guard_name' => 'admin']);
        $this->assertDatabaseHas('permissions', ['name' => 'labels.print', 'guard_name' => 'admin']);
    }

    public function test_permission_name_must_be_unique_in_permissions_table(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');

        $this->actingAs($admin, 'admin')
            ->from(route('admin.permissionCreate'))
            ->post(route('admin.permissionStore'), ['name' => 'orders.view'])
            ->assertSessionHasErrors('name');

        $this->assertSame(1, Permission::where('name', 'orders.view')->count());
    }

    public function test_permission_update_ignores_its_own_row(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');
        $permission = Permission::findByName('orders.view', 'admin');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.permissionUpdate', $permission), ['name' => 'orders.view'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.permissionIndex'));
    }

    public function test_assigning_permissions_to_a_role(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');
        $role = Role::findOrCreate('packer', 'admin');
        $ids = Permission::whereIn('name', ['orders.view', 'orders.update'])->pluck('id')->all();

        $this->actingAs($admin, 'admin')
            ->put(route('admin.roleWithPermissionStore', $role), ['permission_list' => $ids])
            ->assertRedirect(route('admin.roleIndex'));

        $this->assertEqualsCanonicalizing(['orders.view', 'orders.update'], $role->fresh()->permissions->pluck('name')->all());
    }

    public function test_seeders_are_idempotent_and_roles_are_correct(): void
    {
        $this->seed(PermissionSeeder::class);
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(count(PermissionSeeder::PERMISSIONS), Permission::where('guard_name', 'admin')->count());
        $this->assertSame(1, Admin::where('email', AdminSeeder::EMAIL)->count());

        $superAdmin = Admin::where('email', AdminSeeder::EMAIL)->first();
        $this->assertTrue($superAdmin->hasRole('SuperAdmin'));

        $manager = Role::findByName('Manager', 'admin');
        $this->assertFalse($manager->hasPermissionTo('roles.manage'));
        $this->assertFalse($manager->hasPermissionTo('settings.edit'));
        $this->assertTrue($manager->hasPermissionTo('orders.update'));
        $this->assertTrue($manager->hasPermissionTo('settings.view'));
    }

    public function test_gate_before_handles_customers_without_roles(): void
    {
        $customer = User::factory()->create();

        $this->assertFalse(Gate::forUser($customer)->allows('roles.manage'));
    }

    public function test_super_admin_bypasses_any_ability_via_gate_before(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');

        $this->assertTrue(Gate::forUser($admin)->allows('some.ability.that.does.not.exist'));
    }
}
