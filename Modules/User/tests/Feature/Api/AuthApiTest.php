<?php

namespace Modules\User\Tests\Feature\Api;

use App\Models\User;
use Database\Seeders\PassportSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Passport\Passport;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

/** SPEC P18 #4 over the API: register, log in, me, log out (real Passport tokens). */
class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! file_exists(Passport::keyPath('oauth-private.key'))) {
            Artisan::call('passport:keys', ['--no-interaction' => true]);
        }

        $this->seed(PassportSetupSeeder::class);
    }

    private function bearer(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    public function test_register_then_login_me_and_logout(): void
    {
        $register = $this->postJson('/api/v1/auth/register', [
            'name' => 'Karim Ahmed',
            'phone' => '+8801812345678',
            'password' => 'secret-pass-1',
        ]);

        $register->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.phone', '01812345678')
            ->assertJsonPath('data.user.email', null)
            ->assertJsonPath('data.user.phone_verified', false)
            ->assertJsonStructure(['data' => ['user' => ['id', 'name', 'email', 'phone'], 'token', 'token_type']]);
        $this->assertArrayNotHasKey('password', $register->json('data.user'));
        $this->assertArrayNotHasKey('otp', $register->json('data.user'));

        $this->bearer($register->json('data.token'))->getJson('/api/v1/auth/me')
            ->assertOk()->assertJsonPath('data.phone', '01812345678');

        // Log in with the phone in local format.
        $login = $this->postJson('/api/v1/auth/login', ['login_id' => '01812345678', 'password' => 'secret-pass-1']);
        $login->assertOk()->assertJsonPath('data.token_type', 'Bearer');
        $token = $login->json('data.token');

        $this->bearer($token)->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.name', 'Karim Ahmed');

        $this->bearer($token)->postJson('/api/v1/auth/logout')->assertOk()->assertJsonPath('success', true);

        $this->bearer($token)->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.']);
    }

    public function test_login_accepts_phone_or_email_aliases_and_hides_unknown_accounts(): void
    {
        $user = User::factory()->create(['email' => 'buyer@example.test', 'phone' => '01712345678']);

        $this->postJson('/api/v1/auth/login', ['email' => 'buyer@example.test', 'password' => 'password'])
            ->assertOk()->assertJsonPath('data.user.id', $user->id);
        $this->postJson('/api/v1/auth/login', ['phone' => '8801712345678', 'password' => 'password'])
            ->assertOk()->assertJsonPath('data.user.id', $user->id);
        $this->postJson('/api/v1/auth/login', ['login' => '01712345678', 'password' => 'password'])
            ->assertOk();

        $wrong = $this->postJson('/api/v1/auth/login', ['login_id' => 'buyer@example.test', 'password' => 'nope'])
            ->assertUnprocessable()->json();
        $unknown = $this->postJson('/api/v1/auth/login', ['login_id' => 'ghost@example.test', 'password' => 'nope'])
            ->assertUnprocessable()->json();
        $this->assertSame($wrong, $unknown);
    }

    public function test_register_validation_and_duplicate_phone(): void
    {
        User::factory()->create(['phone' => '01912345678']);

        $this->postJson('/api/v1/auth/register', ['name' => 'X', 'phone' => '12345', 'password' => 'short'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'password']);

        $this->postJson('/api/v1/auth/register', ['name' => 'Dup User', 'phone' => '+880 1912-345678', 'password' => 'secret-pass-1'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');

        $this->postJson('/api/v1/auth/register', ['name' => 'Conf User', 'phone' => '01612345678', 'password' => 'secret-pass-1', 'password_confirmation' => 'different'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_register_honours_the_registration_setting(): void
    {
        app(SettingService::class)->set('checkout', 'registration_enabled', false);

        $this->postJson('/api/v1/auth/register', ['name' => 'Late User', 'phone' => '01512345678', 'password' => 'secret-pass-1'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Registration is currently closed.');

        $this->assertDatabaseMissing('users', ['phone' => '01512345678']);
    }

    public function test_inactive_account_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson('/api/v1/auth/login', ['login_id' => $user->email, 'password' => 'password'])
            ->assertForbidden();
    }

    public function test_deprecated_legacy_routes_alias_the_new_controller(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson('/api/v1/user/login', ['login_id' => $user->email, 'password' => 'password'])
            ->assertOk()->json('data.token');

        $this->bearer($token)->getJson('/api/v1/user/full/detail')->assertOk()->assertJsonPath('data.id', $user->id);
        $this->bearer($token)->getJson('/api/v1/user/auth/logout')->assertOk();
        $this->bearer($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_profile_update_and_password_change(): void
    {
        $user = User::factory()->create(['name' => 'Old Name', 'email' => 'old@example.test']);
        $taken = User::factory()->create(['email' => 'taken@example.test']);
        $token = $this->postJson('/api/v1/auth/login', ['login_id' => $user->email, 'password' => 'password'])->json('data.token');

        $this->bearer($token)->putJson('/api/v1/profile', ['name' => 'New Name', 'email' => 'NEW@Example.test'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.email', 'new@example.test');

        $this->bearer($token)->putJson('/api/v1/profile', ['name' => 'New Name', 'email' => $taken->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->bearer($token)->putJson('/api/v1/profile/password', ['current_password' => 'wrong', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $newToken = $this->bearer($token)->putJson('/api/v1/profile/password', [
            'current_password' => 'password',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertOk()->json('data.token');

        // The old token is revoked, the new one works, and the new password logs in.
        $this->bearer($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
        $this->bearer($newToken)->getJson('/api/v1/auth/me')->assertOk();
        $this->postJson('/api/v1/auth/login', ['login_id' => 'new@example.test', 'password' => 'brand-new-pass'])->assertOk();
    }
}
