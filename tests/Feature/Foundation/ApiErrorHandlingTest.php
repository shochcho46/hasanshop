<?php

namespace Tests\Feature\Foundation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_404_uses_contract_and_leaks_nothing(): void
    {
        $response = $this->get('/api/v1/this-route-does-not-exist');

        $response->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Resource not found.']);

        $body = $response->getContent();
        foreach (['file', 'line', 'trace', 'exception'] as $key) {
            $this->assertArrayNotHasKey($key, $response->json());
        }
        $this->assertStringNotContainsString(str_replace('\\', '\\\\', base_path()), $body);
    }

    public function test_api_404_is_json_even_without_accept_header_and_with_debug_on(): void
    {
        config(['app.debug' => true]);

        $response = $this->call('GET', '/api/nothing-here');

        $response->assertNotFound()->assertJsonPath('success', false);
        $this->assertArrayNotHasKey('file', $response->json());
        $this->assertArrayNotHasKey('line', $response->json());
    }

    public function test_api_401_for_protected_endpoint(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.']);
    }

    public function test_api_405_for_wrong_method(): void
    {
        $this->getJson('/api/v1/auth/login')
            ->assertStatus(405)
            ->assertJsonPath('success', false);
    }

    public function test_api_422_validation_errors_use_errors_key(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Validation failed')
            ->assertJsonValidationErrors(['login_id', 'password']);
    }

    public function test_api_429_when_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', ['login_id' => 'x@example.test', 'password' => 'nope']);
        }

        $this->postJson('/api/v1/auth/login', ['login_id' => 'x@example.test', 'password' => 'nope'])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }
}
