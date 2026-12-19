<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use Database\Seeders\PassportSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ApiAuthTest extends TestCase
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

    public function test_passport_setup_seeder_is_idempotent(): void
    {
        $this->seed(PassportSetupSeeder::class);

        $this->assertSame(1, Passport::client()->newQuery()->count());
    }

    public function test_oauth_tables_use_the_passport_13_schema(): void
    {
        $this->assertTrue(Schema::hasColumn('oauth_clients', 'grant_types'));
        $this->assertTrue(Schema::hasTable('oauth_device_codes'));
        $this->assertFalse(Schema::hasTable('oauth_personal_access_clients'));
    }

    public function test_login_issues_a_token_with_the_response_contract(): void
    {
        $user = User::factory()->create(['email' => 'buyer@example.test', 'phone' => '01712345678']);

        $response = $this->postJson('/api/v1/auth/login', ['login_id' => 'buyer@example.test', 'password' => 'password']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.phone', '01712345678')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['success', 'message', 'data' => ['user' => ['id', 'name', 'email', 'phone'], 'token']]);

        $this->assertArrayNotHasKey('password', $response->json('data.user'));

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_login_with_bd_phone_in_international_format(): void
    {
        User::factory()->create(['phone' => '01912345678']);

        $this->postJson('/api/v1/auth/login', ['login_id' => '+8801912345678', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_legacy_login_path_still_works(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/user/login', ['login_id' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);
    }

    public function test_wrong_credentials_return_generic_422(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/v1/auth/login', ['login_id' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid credentials.');

        $this->postJson('/api/v1/auth/login', ['login_id' => 'nobody@example.test', 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Invalid credentials.');
    }

    public function test_inactive_customer_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->postJson('/api/v1/auth/login', ['login_id' => $user->email, 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_me_ignores_user_id_parameter(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();

        Passport::actingAs($me, [], 'api');

        $this->getJson('/api/v1/auth/me?user_id='.$other->id)
            ->assertOk()
            ->assertJsonPath('data.id', $me->id);

        $this->getJson('/api/v1/user/full/detail?user_id='.$other->id)
            ->assertOk()
            ->assertJsonPath('data.id', $me->id);
    }

    public function test_logout_revokes_the_token(): void
    {
        $user = User::factory()->create();
        $token = $this->postJson('/api/v1/auth/login', ['login_id' => $user->email, 'password' => 'password'])->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
