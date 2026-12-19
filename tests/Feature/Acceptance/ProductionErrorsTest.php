<?php

namespace Tests\Feature\Acceptance;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/**
 * Phase 13 security review: with APP_DEBUG=false a crash shows the generic error page on the web
 * and the generic JSON envelope on the API. No message, file path, SQL or trace leaks.
 */
class ProductionErrorsTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'SQLSTATE[42S02] select * from secret_table where password = hunter2';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);

        Route::middleware('web')->get('qa-boom', fn () => throw new RuntimeException(self::SECRET));
        Route::middleware('api')->get('api/v1/qa-boom', fn () => throw new RuntimeException(self::SECRET));
    }

    public function test_the_web_shows_the_generic_error_page(): void
    {
        $response = $this->get('/qa-boom');

        $response->assertStatus(500)->assertSee('Something went wrong');
        $body = (string) $response->getContent();
        $this->assertStringNotContainsString('SQLSTATE', $body);
        $this->assertStringNotContainsString('hunter2', $body);
        $this->assertStringNotContainsString('RuntimeException', $body);
        $this->assertStringNotContainsString(base_path(), $body);
    }

    public function test_the_api_returns_the_generic_json_envelope(): void
    {
        $response = $this->getJson('/api/v1/qa-boom');

        $response->assertStatus(500)->assertExactJson([
            'success' => false,
            'message' => 'Server error. Please try again later.',
        ]);
        $this->assertStringNotContainsString('SQLSTATE', (string) $response->getContent());
    }

    public function test_debug_details_are_never_added_outside_the_local_environment(): void
    {
        config(['app.debug' => true]); // APP_ENV is "testing", not "local"

        $response = $this->getJson('/api/v1/qa-boom');

        $response->assertStatus(500)->assertJsonMissingPath('debug');
        $this->assertStringNotContainsString('hunter2', (string) $response->getContent());
    }

    public function test_unknown_pages_are_a_friendly_404(): void
    {
        $this->get('/definitely-not-a-page')->assertNotFound()->assertDontSee('NotFoundHttpException');
    }
}
