<?php

namespace Modules\Role\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Role::findOrCreate('Manager', 'admin')->givePermissionTo(['orders.view', 'dashboard.view']);
    }

    private function manager(): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo('roles.manage');

        return $admin;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Karim Staff',
            'email' => 'karim@example.test',
            'phone' => '+8801712000111',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'role' => 'Manager',
            'status' => '1',
        ], $overrides);
    }

    public function test_pages_need_roles_manage(): void
    {
        $this->get(route('admin.admins.index'))->assertRedirect(route('adminLogin'));

        $plain = Admin::factory()->create();
        $this->actingAs($plain, 'admin')->get(route('admin.admins.index'))->assertForbidden();
        $this->actingAs($plain, 'admin')->post(route('admin.admins.store'), $this->payload())->assertForbidden();

        $this->actingAs($this->manager(), 'admin')->get(route('admin.admins.index'))->assertOk()->assertSee('Admins');
        $this->get(route('admin.admins.create'))->assertOk()->assertSee('Manager');
    }

    public function test_create_admin_with_role_normalises_phone_and_can_sign_in(): void
    {
        $this->actingAs($this->manager(), 'admin')
            ->post(route('admin.admins.store'), $this->payload())
            ->assertRedirect(route('admin.admins.index'));

        $created = Admin::where('email', 'karim@example.test')->firstOrFail();
        $this->assertSame('01712000111', $created->phone);
        $this->assertTrue($created->hasRole('Manager'));
        $this->assertTrue($created->isActive());
        $this->assertTrue(Hash::check('secret-pass', $created->password));

        auth('admin')->logout();
        $this->post(route('adminValidateLogin'), ['email_or_phone' => '01712000111', 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_validation_and_duplicates(): void
    {
        $existing = Admin::factory()->create(['email' => 'taken@example.test', 'phone' => '01812000222']);

        $this->actingAs($this->manager(), 'admin')
            ->post(route('admin.admins.store'), $this->payload(['email' => 'taken@example.test', 'phone' => '018-1200-0222', 'password_confirmation' => 'nope', 'role' => 'Ghost']))
            ->assertSessionHasErrors(['email', 'phone', 'password', 'role']);

        $this->assertSame(2, Admin::count());
        $this->assertNotNull($existing->fresh());
    }

    public function test_edit_assigns_role_and_keeps_password_when_empty(): void
    {
        $target = Admin::factory()->create();
        $oldHash = $target->password;

        $this->actingAs($this->manager(), 'admin')
            ->put(route('admin.admins.update', $target), $this->payload(['email' => $target->email, 'phone' => $target->phone, 'password' => '', 'password_confirmation' => '', 'name' => 'Renamed']))
            ->assertRedirect(route('admin.admins.index'));

        $target->refresh();
        $this->assertSame('Renamed', $target->name);
        $this->assertTrue($target->hasRole('Manager'));
        $this->assertSame($oldHash, $target->password);
    }

    public function test_activate_and_deactivate_but_never_yourself(): void
    {
        $manager = $this->manager();
        $target = Admin::factory()->create();

        $this->actingAs($manager, 'admin')->patch(route('admin.admins.toggle', $target))->assertRedirect();
        $this->assertFalse($target->fresh()->isActive());

        // A deactivated admin cannot sign in; toggling again re-activates.
        auth('admin')->logout();
        $this->post(route('adminValidateLogin'), ['email_or_phone' => $target->email, 'password' => 'password']);
        $this->assertGuest('admin');
        $this->actingAs($manager, 'admin')->patch(route('admin.admins.toggle', $target));
        $this->assertTrue($target->fresh()->isActive());

        $this->patch(route('admin.admins.toggle', $manager))->assertSessionHas('alert-type', 'error');
        $this->assertTrue($manager->fresh()->isActive());

        // Own role cannot be changed through the edit form.
        $this->put(route('admin.admins.update', $manager), $this->payload(['email' => $manager->email, 'phone' => $manager->phone, 'password' => '', 'password_confirmation' => '', 'role' => 'Manager', 'status' => '0']));
        $this->assertFalse($manager->fresh()->hasRole('Manager'));
        $this->assertTrue($manager->fresh()->isActive());
    }

    public function test_only_a_super_admin_can_grant_or_touch_super_admin(): void
    {
        $super = Admin::factory()->create();
        $super->assignRole('SuperAdmin');
        $manager = $this->manager();

        $this->actingAs($manager, 'admin')->post(route('admin.admins.store'), $this->payload(['role' => 'SuperAdmin']))->assertForbidden();
        $this->patch(route('admin.admins.toggle', $super))->assertForbidden();
        $this->get(route('admin.admins.edit', $super))->assertForbidden();
        $this->assertTrue($super->fresh()->isActive());

        $this->actingAs($super, 'admin')->post(route('admin.admins.store'), $this->payload(['role' => 'SuperAdmin']))->assertRedirect(route('admin.admins.index'));
        $this->assertTrue(Admin::where('email', 'karim@example.test')->first()->hasRole('SuperAdmin'));
    }
}
