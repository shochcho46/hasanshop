<?php

namespace Modules\User\Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\User\Models\CustomerAddress;
use Tests\TestCase;

class AdminCustomersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function viewer(): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo('customers.view');

        return $admin;
    }

    public function test_customers_view_permission_is_enforced(): void
    {
        $customer = User::factory()->create();
        $admin = Admin::factory()->create();

        $this->actingAs($admin, 'admin')->get(route('admin.customers.index'))->assertForbidden();
        $this->actingAs($admin, 'admin')->get(route('admin.customers.show', $customer))->assertForbidden();
    }

    public function test_guest_is_redirected_to_admin_login_and_customers_cannot_enter(): void
    {
        $this->get(route('admin.customers.index'))->assertRedirect(route('adminLogin'));

        $customer = User::factory()->create();
        $this->actingAs($customer, 'web')->get(route('admin.customers.index'))->assertRedirect(route('adminLogin'));
    }

    public function test_list_and_search_by_name_phone_and_email(): void
    {
        User::factory()->create(['name' => 'Rahim Uddin', 'phone' => '01712345678', 'email' => 'rahim@example.test']);
        User::factory()->create(['name' => 'Karim Mia', 'phone' => '01812345678', 'email' => 'karim@example.test']);
        $admin = $this->viewer();

        $this->actingAs($admin, 'admin')->get(route('admin.customers.index'))
            ->assertOk()->assertSee('Rahim Uddin')->assertSee('Karim Mia');

        $this->actingAs($admin, 'admin')->get(route('admin.customers.index', ['q' => 'Rahim']))
            ->assertOk()->assertSee('Rahim Uddin')->assertDontSee('Karim Mia');

        $this->actingAs($admin, 'admin')->get(route('admin.customers.index', ['q' => '+8801812345678']))
            ->assertOk()->assertSee('Karim Mia')->assertDontSee('Rahim Uddin');

        $this->actingAs($admin, 'admin')->get(route('admin.customers.index', ['q' => 'rahim@example']))
            ->assertOk()->assertSee('Rahim Uddin')->assertDontSee('Karim Mia');
    }

    public function test_detail_page_shows_profile_and_addresses(): void
    {
        $customer = User::factory()->create(['name' => 'Rahim Uddin']);
        CustomerAddress::factory()->for($customer)->default()->create(['address_line' => 'House 12, Road 5']);

        $this->actingAs($this->viewer(), 'admin')->get(route('admin.customers.show', $customer))
            ->assertOk()->assertSee('Rahim Uddin')->assertSee('House 12, Road 5');
    }

    public function test_superadmin_sees_customers_menu(): void
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');

        $this->actingAs($admin, 'admin')->get(route('admin.customers.index'))->assertOk()->assertSee(route('admin.customers.index'));
    }
}
