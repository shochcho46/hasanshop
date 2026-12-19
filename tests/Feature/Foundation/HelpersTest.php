<?php

namespace Tests\Feature\Foundation;

use App\Jobs\SendSmsJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class HelpersTest extends TestCase
{
    use RefreshDatabase;

    public function test_validation_mobile_number_normalises_bd_numbers(): void
    {
        $this->assertSame('01712345678', validationMobileNumber('01712345678', 'BD'));
        $this->assertSame('01712345678', validationMobileNumber('+8801712345678', 'BD'));
        $this->assertSame('01712345678', validationMobileNumber('8801712345678'));
        $this->assertSame('01912345678', validationMobileNumber(' 01912345678 '));
        $this->assertNull(validationMobileNumber('12345'));
        $this->assertNull(validationMobileNumber(''));
    }

    public function test_money_helper_formats_taka(): void
    {
        $this->assertSame('৳1,200', money('1200.00'));
        $this->assertSame('৳99.50', money('99.5'));
        $this->assertSame('৳0', money(null));
        $this->assertSame('৳1,500', money(1500));
    }

    public function test_send_sms_is_a_logged_noop_without_credentials(): void
    {
        Http::fake();
        config(['services.sms.key' => null]);

        $this->assertSame('not_configured', sendSms('01712345678', 'hello'));
        Http::assertNothingSent();
    }

    public function test_send_sms_posts_to_gateway_when_configured(): void
    {
        Http::fake(['*' => Http::response('ok', 200)]);
        config([
            'services.sms.key' => 'test-key',
            'services.sms.sender_id' => '8800000000',
            'services.sms.url' => 'https://sms.example.test/api',
        ]);

        $this->assertSame('success', sendSms('01712345678', 'hello'));
        Http::assertSent(fn ($request) => $request->url() === 'https://sms.example.test/api'
            && $request['api_key'] === 'test-key'
            && $request['number'] === '01712345678');
    }

    public function test_limit_verification_issues_hashed_otp_and_enforces_daily_limit(): void
    {
        Queue::fake();
        config(['auth.otp.max_per_day' => 2]);
        $user = User::factory()->create();

        $this->assertTrue(limitVerification($user));
        $this->assertTrue(limitVerification($user));
        $this->assertFalse(limitVerification($user), 'third OTP of the day must be refused');

        Queue::assertPushed(SendSmsJob::class, 2);

        $user->refresh();
        $this->assertSame(2, $user->otp_sent_count);
        $this->assertNotNull($user->otp_expires_at);
        $this->assertDoesNotMatchRegularExpression('/^\d{6}$/', $user->otp, 'OTP must be stored hashed');
    }

    public function test_verify_otp_rejects_expired_codes_and_limits_attempts(): void
    {
        config(['auth.otp.max_attempts' => 3]);
        $user = User::factory()->create();

        $code = issueOtp($user);
        $this->assertFalse(verifyOtp($user, $code === '000000' ? '000001' : '000000'));
        $this->assertTrue(verifyOtp($user->fresh(), $code));
        $this->assertFalse(verifyOtp($user->fresh(), $code), 'an OTP can be used only once');

        $code = issueOtp($user->fresh());
        $user->forceFill(['otp_expires_at' => now()->subMinute()])->save();
        $this->assertFalse(verifyOtp($user->fresh(), $code), 'expired OTP');

        $fresh = $user->fresh();
        $code = issueOtp($fresh);
        $wrong = $code === '111111' ? '222222' : '111111';
        foreach (range(1, 3) as $ignored) {
            $this->assertFalse(verifyOtp($user->fresh(), $wrong));
        }
        $this->assertFalse(verifyOtp($user->fresh(), $code), 'correct code is refused after too many attempts');
    }
}
