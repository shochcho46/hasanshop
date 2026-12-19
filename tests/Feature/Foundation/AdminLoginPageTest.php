<?php

namespace Tests\Feature\Foundation;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

/** Phase 11: branded admin sign-in page. */
class AdminLoginPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_renders_with_store_branding(): void
    {
        app(SettingService::class)->set('general', 'store_name', 'Bazaar Bangla');

        $this->get(route('adminLogin'))
            ->assertOk()
            ->assertSee('Bazaar Bangla')
            ->assertSee('Sign in to the back office')
            ->assertSee(route('adminValidateLogin'), false)
            ->assertSee(route('loadForgetMyPass'), false)
            ->assertSee('name="email_or_phone"', false)
            ->assertSee('css/admin-theme.css', false)
            ->assertDontSee('AdminLTE');
    }

    public function test_password_reset_screens_share_the_branded_card_and_post_no_account_id(): void
    {
        app(SettingService::class)->set('general', 'store_name', 'Bazaar Bangla');
        $admin = Admin::factory()->create(['email' => 'reset@example.test']);

        $this->get(route('loadForgetMyPass'))
            ->assertOk()
            ->assertSee('Bazaar Bangla')
            ->assertSee(route('findUser'), false)
            ->assertSee(route('adminLogin'), false)
            ->assertDontSee('AdminLTE');

        $this->post(route('findUser'), ['email_or_phone' => $admin->email])->assertRedirect(route('otpLoad'));

        $this->get(route('otpLoad'))
            ->assertOk()
            ->assertViewIs('auth.admin.otp')
            ->assertSee('Bazaar Bangla')
            ->assertSee(route('validateOtp'), false)
            ->assertSee('A reset code has been sent.')
            ->assertDontSee('name="uuid"', false)
            ->assertDontSee('AdminLTE');

        $this->post(route('validateOtp'), ['otp' => ['1', '2', '3', '4', '5', '6']])
            ->assertOk()
            ->assertViewIs('auth.admin.otp')
            ->assertSee('Wrong or expired OTP');
    }

    public function test_failed_login_message_is_shown_on_the_page(): void
    {
        $this->followingRedirects()
            ->from(route('adminLogin'))
            ->post(route('adminValidateLogin'), ['email_or_phone' => 'nobody@example.test', 'password' => 'wrong'])
            ->assertOk()
            ->assertSee('Wrong Credential');
    }
}
