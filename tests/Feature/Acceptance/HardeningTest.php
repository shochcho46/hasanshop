<?php

namespace Tests\Feature\Acceptance;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Phase 13 hardening: the fixes made during the security and performance review. */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_lazy_loading_is_prevented_outside_production(): void
    {
        $this->assertTrue(Model::preventsLazyLoading());
    }

    public function test_web_registration_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('storRegistration'), ['name' => 'Spam', 'phone' => '01700000000', 'password' => 'x'])
                ->assertStatus(302);
        }

        $this->post(route('storRegistration'), ['name' => 'Spam', 'phone' => '01700000000', 'password' => 'x'])
            ->assertStatus(429);
    }

    public function test_customer_login_regenerates_the_session(): void
    {
        $user = User::factory()->create(['phone' => '01712345678', 'password' => 'secret-pass-1']);

        $this->get(route('login'))->assertOk();
        $before = session()->getId();

        $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'secret-pass-1'])->assertRedirect();

        $this->assertAuthenticatedAs($user, 'web');
        $this->assertNotSame($before, session()->getId());
    }

    public function test_an_admin_without_the_dashboard_lands_on_their_first_allowed_section(): void
    {
        $this->seed(PermissionSeeder::class);
        $packer = Admin::factory()->create(['email' => 'packer@example.test']);
        $packer->givePermissionTo(['orders.view', 'orders.update']);

        $this->post(route('adminValidateLogin'), ['email_or_phone' => 'packer@example.test', 'password' => 'password'])
            ->assertRedirect(route('admin.orders.index'));
        $this->get(route('admin.orders.index'))->assertOk();
    }

    public function test_a_logo_svg_with_script_is_rejected_and_a_plain_svg_is_accepted(): void
    {
        Storage::fake('public');
        $this->seed(PermissionSeeder::class);
        $admin = Admin::factory()->create();
        $admin->givePermissionTo(['settings.view', 'settings.edit']);

        $payload = [
            'store_name' => 'Hasan Shop',
            'currency_symbol' => '৳',
            'timezone' => 'Asia/Dhaka',
            'site_status' => 'live',
        ];

        $evil = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(document.cookie)</script></svg>');
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $payload + ['logo' => $evil])
            ->assertSessionHasErrors('logo');

        $handler = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="10" height="10"/></svg>');
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $payload + ['logo' => $handler])
            ->assertSessionHasErrors('logo');

        $plain = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10" fill="#4F46E5"/></svg>');
        $this->actingAs($admin, 'admin')
            ->put(route('admin.settings.update', 'general'), $payload + ['logo' => $plain])
            ->assertSessionHasNoErrors();
        $this->assertNotNull(setting('general.logo'));
    }
}
