<?php

namespace Tests\Feature\Foundation;

use App\ApiResponseTrait;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\User\Transformers\UserResource;
use Tests\TestCase;

class RoutesAndSchemaTest extends TestCase
{
    use ApiResponseTrait;
    use RefreshDatabase;

    public function test_scaffold_wildcard_routes_are_gone(): void
    {
        $uris = collect(Route::getRoutes()->getRoutes())->map->uri()->all();

        $this->assertNotContains('admin/{admin}', $uris);
        $this->assertNotContains('user/{user}', $uris);
        $this->assertNotContains('api/v1/admin/{admin}', $uris);
        $this->assertNotContains('api/v1/user/{user}', $uris);
        $this->assertNotContains('api/v1/role/{role}', $uris);
    }

    public function test_legacy_route_names_still_exist(): void
    {
        foreach (['home', 'login', 'registration', 'adminLogin', 'admin.dashboard', 'admin.logout', 'user.dashboard', 'user.logout'] as $name) {
            $this->assertTrue(Route::has($name), "route [{$name}] must exist");
        }
    }

    public function test_customer_dashboard_route_is_not_captured_by_a_wildcard(): void
    {
        $user = User::factory()->create();

        // Phase 03: the legacy customer dashboard redirects to the account area.
        $this->actingAs($user)->get('/user/dashboard')->assertRedirect(route('account.dashboard'));
        $this->actingAs($user)->get(route('account.dashboard'))->assertOk();
    }

    public function test_users_email_is_nullable_and_otp_columns_exist(): void
    {
        $user = User::factory()->withoutEmail()->create();

        $this->assertNull($user->fresh()->email);

        foreach (['phone_verified_at', 'status', 'otp', 'otp_expires_at', 'otp_attempts', 'otp_sent_count', 'otp_sent_date'] as $column) {
            $this->assertTrue(Schema::hasColumn('users', $column), "users.{$column}");
        }
        foreach (['otp_expires_at', 'otp_attempts', 'otp_sent_count', 'otp_sent_date'] as $column) {
            $this->assertTrue(Schema::hasColumn('admins', $column), "admins.{$column}");
        }
    }

    public function test_user_factory_produces_unique_valid_bd_phones(): void
    {
        $phones = User::factory()->count(25)->create()->pluck('phone');

        $this->assertCount(25, $phones->unique());
        $phones->each(fn ($phone) => $this->assertMatchesRegularExpression('/^01[3-9]\d{8}$/', $phone));
    }

    public function test_success_envelope_and_pagination_meta(): void
    {
        User::factory()->count(3)->create();

        $paginated = UserResource::collection(User::query()->paginate(2));
        $payload = $this->successResponse($paginated, 'Customers')->getData(true);

        $this->assertTrue($payload['success']);
        $this->assertSame('Customers', $payload['message']);
        $this->assertCount(2, $payload['data']);
        $this->assertSame(['current_page' => 1, 'last_page' => 2, 'per_page' => 2, 'total' => 3], $payload['meta']['pagination']);
        $this->assertArrayHasKey('phone', $payload['data'][0]);
    }

    public function test_error_envelope(): void
    {
        $response = $this->errorResponse('Duplicate order', 409, ['idempotency_key' => ['Already used.']]);

        $this->assertSame(409, $response->status());
        $this->assertSame([
            'success' => false,
            'message' => 'Duplicate order',
            'errors' => ['idempotency_key' => ['Already used.']],
        ], $response->getData(true));
    }
}
