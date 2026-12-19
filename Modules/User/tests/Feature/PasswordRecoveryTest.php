<?php

namespace Modules\User\Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** End-to-end OTP-by-SMS password recovery (phase 00 flow) for a phone-only customer. */
class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_only_customer_recovers_password_by_sms_and_logs_in(): void
    {
        Queue::fake();
        $user = User::factory()->withoutEmail()->create(['phone' => '01712345678', 'password' => 'forgotten1']);

        $this->get(route('forgetMyPass'))->assertOk();
        $this->post(route('searchUser'), ['email_or_phone' => '+8801712345678'])->assertRedirect(route('userOtpLoad'));
        $this->get(route('userOtpLoad'))->assertOk();

        $job = collect(Queue::pushed(SendSmsJob::class))->last();
        $this->assertSame('01712345678', $job->mobile);
        preg_match('/(\d{6})/', $job->message, $m);

        $this->post(route('validateUserOtp'), ['otp' => str_split($m[1])])->assertOk()->assertViewIs('auth.passconfirm');
        $this->post(route('updateUserPassword'), ['password' => 'brand-new1', 'password_confirmation' => 'brand-new1'])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('brand-new1', $user->fresh()->password));

        $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'brand-new1'])
            ->assertRedirect(route('account.dashboard'));
        $this->assertAuthenticatedAs($user, 'web');
    }
}
