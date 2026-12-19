<?php

namespace Modules\Role\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Spatie\Permission\Models\Role;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: roles, permissions and admin-user pages in Bangla (permission keys never change). */
class BanglaRoleTest extends I18nTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function manager(): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo('roles.manage');

        return $admin;
    }

    public function test_roles_permissions_and_admins_pages_render_in_bangla(): void
    {
        $role = Role::findOrCreate('Manager', 'admin');
        $this->actingAs($this->manager(), 'admin')->withSession(['locale' => 'bn']);

        $this->get(route('admin.roleIndex'))->assertOk()
            ->assertSee('রোল')
            ->assertSee('Manager')
            ->assertDontSee('No items found.');

        $this->get(route('admin.roleWithPermission', $role))->assertOk()
            ->assertSee('পারমিশন দিন')
            ->assertSee('পণ্য দেখা')
            ->assertSee('products.view')
            ->assertDontSee('Assign Permissions');

        $this->get(route('admin.permissionIndex'))->assertOk()
            ->assertSee('ছোট ছোট অনুমতি, যা দিয়ে রোল তৈরি হয়।')
            ->assertDontSee('Fine-grained abilities');

        $this->get(route('admin.admins.index'))->assertOk()
            ->assertSee('নতুন অ্যাডমিন')
            ->assertSee('আপনি')
            ->assertDontSee('New admin');

        $this->get(route('admin.admins.create'))->assertOk()
            ->assertSee('পুরো নাম')
            ->assertSee('placeholder="01XXXXXXXXX"', false)
            ->assertDontSee('Full name');
    }

    public function test_role_flash_message_is_bangla(): void
    {
        $this->actingAs($this->manager(), 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.roleStore'), ['name' => 'packer'])
            ->assertRedirect(route('admin.roleIndex'))
            ->assertSessionHas('message', 'রোল সফলভাবে তৈরি হয়েছে!');
    }
}
