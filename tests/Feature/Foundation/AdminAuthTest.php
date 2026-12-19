<?php

namespace Tests\Feature\Foundation;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_loads(): void
    {
        $this->get(route('adminLogin'))->assertOk()->assertSee(route('adminValidateLogin'), false);
    }

    public function test_guest_is_redirected_from_admin_dashboard_to_admin_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('adminLogin'));
    }

    public function test_guest_is_redirected_from_customer_dashboard_to_customer_login(): void
    {
        $this->get('/user/dashboard')->assertRedirect(route('login'));
    }

    public function test_admin_can_log_in_with_email_and_reach_dashboard(): void
    {
        $this->seed(PermissionSeeder::class);
        $admin = Admin::factory()->create(['email' => 'boss@example.test']);
        $admin->assignRole('SuperAdmin');

        $this->post(route('adminValidateLogin'), [
            'email_or_phone' => 'boss@example.test',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_admin_can_log_in_with_international_phone_format(): void
    {
        $admin = Admin::factory()->create(['phone' => '01811111111']);

        $this->post(route('adminValidateLogin'), [
            'email_or_phone' => '+8801811111111',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = Admin::factory()->create();

        $this->from(route('adminLogin'))->post(route('adminValidateLogin'), [
            'email_or_phone' => $admin->email,
            'password' => 'wrong-password',
        ])->assertRedirect(route('adminLogin'));

        $this->assertGuest('admin');
    }

    public function test_blacklisted_admin_is_not_left_logged_in(): void
    {
        $admin = Admin::factory()->inactive()->create();

        $this->from(route('adminLogin'))->post(route('adminValidateLogin'), [
            'email_or_phone' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('adminLogin'));

        $this->assertGuest('admin');
    }

    public function test_admin_model_hides_secrets(): void
    {
        $admin = Admin::factory()->create(['otp' => 'secret-hash']);
        $array = $admin->toArray();

        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('otp', $array);
        $this->assertArrayNotHasKey('remember_token', $array);
    }
}
