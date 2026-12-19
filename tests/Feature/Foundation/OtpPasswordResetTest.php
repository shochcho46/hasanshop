<?php

namespace Tests\Feature\Foundation;

use App\Mail\ForgetPassMail;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /** Capture the plain OTP from the queued reset mail. */
    private function sentCode(): string
    {
        $code = null;
        Mail::assertQueued(ForgetPassMail::class, function (ForgetPassMail $mail) use (&$code) {
            preg_match('/(\d{6})/', $mail->messageContent, $m);
            $code = $m[1] ?? null;

            return true;
        });
        $this->assertNotNull($code);

        return $code;
    }

    private function otpPayload(string $code): array
    {
        return ['otp' => str_split($code)];
    }

    public function test_update_password_without_verified_session_is_refused(): void
    {
        $victim = User::factory()->create();

        $this->post(route('updateUserPassword'), [
            'uuid' => $victim->id,
            'password' => 'hacked-password',
            'password_confirmation' => 'hacked-password',
        ])->assertRedirect(route('forgetMyPass'));

        $this->assertTrue(Hash::check('password', $victim->fresh()->password));
    }

    public function test_otp_reset_cannot_change_another_users_password_via_uuid(): void
    {
        $attacker = User::factory()->create(['email' => 'attacker@example.test']);
        $victim = User::factory()->create(['email' => 'victim@example.test']);

        // Attacker completes the flow for their own account...
        $this->post(route('searchUser'), ['email_or_phone' => 'attacker@example.test'])->assertRedirect(route('userOtpLoad'));
        $this->get(route('userOtpLoad'))->assertOk();
        $this->post(route('validateUserOtp'), $this->otpPayload($this->sentCode()) + ['uuid' => $victim->id])
            ->assertOk()->assertViewIs('auth.passconfirm');

        // ...then tampers with the uuid field.
        $this->post(route('updateUserPassword'), [
            'uuid' => $victim->id,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('password', $victim->fresh()->password), 'victim password must not change');
        $this->assertTrue(Hash::check('new-password-123', $attacker->fresh()->password), 'only the verified account changes');
    }

    public function test_otp_cannot_be_validated_for_another_user_via_uuid(): void
    {
        $attacker = User::factory()->create(['email' => 'attacker@example.test']);
        $victim = User::factory()->create(['email' => 'victim@example.test']);

        $this->post(route('searchUser'), ['email_or_phone' => 'attacker@example.test']);
        $this->get(route('userOtpLoad'));
        $attackerCode = $this->sentCode();

        // Victim's OTP gets issued too (by the victim) - the attacker's session still points at the attacker.
        issueOtp($victim);
        $this->post(route('validateUserOtp'), $this->otpPayload($attackerCode) + ['uuid' => $victim->id])->assertOk();

        $this->assertSame(['guard' => 'web', 'user_id' => $attacker->id], array_intersect_key(session('password_reset'), ['guard' => 1, 'user_id' => 1]));
    }

    public function test_reset_window_expires(): void
    {
        $user = User::factory()->create();

        $this->post(route('searchUser'), ['email_or_phone' => $user->email]);
        $this->get(route('userOtpLoad'));
        $this->post(route('validateUserOtp'), $this->otpPayload($this->sentCode()))->assertViewIs('auth.passconfirm');

        $this->travel(11)->minutes();

        $this->post(route('updateUserPassword'), [
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('forgetMyPass'));

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_expired_otp_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post(route('searchUser'), ['email_or_phone' => $user->email]);
        $this->get(route('userOtpLoad'));
        $code = $this->sentCode();

        $this->travel(6)->minutes();

        $this->post(route('validateUserOtp'), $this->otpPayload($code))->assertViewIs('auth.userotp');
        $this->assertNull(session('password_reset'));
    }

    public function test_reset_token_is_single_use(): void
    {
        $user = User::factory()->create();

        $this->post(route('searchUser'), ['email_or_phone' => $user->email]);
        $this->get(route('userOtpLoad'));
        $this->post(route('validateUserOtp'), $this->otpPayload($this->sentCode()));
        $this->post(route('updateUserPassword'), [
            'password' => 'first-new-pass',
            'password_confirmation' => 'first-new-pass',
        ])->assertRedirect(route('login'));

        $this->post(route('updateUserPassword'), [
            'password' => 'second-new-pass',
            'password_confirmation' => 'second-new-pass',
        ])->assertRedirect(route('forgetMyPass'));

        $this->assertTrue(Hash::check('first-new-pass', $user->fresh()->password));
    }

    public function test_otp_send_route_is_rate_limited(): void
    {
        $user = User::factory()->create();
        $this->post(route('searchUser'), ['email_or_phone' => $user->email]);

        for ($i = 0; $i < 5; $i++) {
            $this->get(route('userOtpLoad'))->assertOk();
        }

        $this->get(route('userOtpLoad'))->assertStatus(429);
    }

    public function test_admin_reset_cannot_target_another_admin_via_uuid(): void
    {
        $attacker = Admin::factory()->create(['email' => 'a1@example.test']);
        $victim = Admin::factory()->create(['email' => 'a2@example.test']);

        $this->post(route('updatePassword'), [
            'uuid' => $victim->id,
            'password' => 'hacked-password',
            'password_confirmation' => 'hacked-password',
        ])->assertRedirect(route('loadForgetMyPass'));

        $this->post(route('findUser'), ['email_or_phone' => 'a1@example.test'])->assertRedirect(route('otpLoad'));
        $this->get(route('otpLoad'))->assertOk();
        $this->post(route('validateOtp'), $this->otpPayload($this->sentCode()) + ['uuid' => $victim->id])
            ->assertViewIs('auth.admin.confirmpass');

        $this->post(route('updatePassword'), [
            'uuid' => $victim->id,
            'password' => 'new-admin-pass',
            'password_confirmation' => 'new-admin-pass',
        ])->assertRedirect(route('adminLogin'));

        $this->assertTrue(Hash::check('password', $victim->fresh()->password));
        $this->assertTrue(Hash::check('new-admin-pass', $attacker->fresh()->password));
    }

    public function test_customer_reset_session_cannot_be_used_on_admin_endpoint(): void
    {
        $user = User::factory()->create(['email' => 'same@example.test']);
        $admin = Admin::factory()->create(['email' => 'other@example.test']);

        $this->post(route('searchUser'), ['email_or_phone' => $user->email]);
        $this->get(route('userOtpLoad'));
        $this->post(route('validateUserOtp'), $this->otpPayload($this->sentCode()));

        $this->post(route('updatePassword'), [
            'uuid' => $admin->id,
            'password' => 'new-admin-pass',
            'password_confirmation' => 'new-admin-pass',
        ])->assertRedirect(route('loadForgetMyPass'));

        $this->assertTrue(Hash::check('password', $admin->fresh()->password));
    }

    public function test_google_login_reports_not_configured(): void
    {
        config(['services.google.client_id' => null, 'services.google.client_secret' => null]);

        $this->get(route('googleOauthCallBack'))->assertRedirect(route('login'))->assertSessionHas('alert-type', 'error');
        $this->get(route('googleOauthLoad'))->assertRedirect(route('login'));
    }
}
