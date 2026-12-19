<?php

namespace Modules\User\Tests\Feature\Api;

use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** SPEC P14 / P18 #21: admin functionality is never reachable through the API. */
class ApiRouteSecurityTest extends TestCase
{
    /** @return list<RoutingRoute> */
    private function apiRoutes(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn (RoutingRoute $route) => str_starts_with($route->uri(), 'api/') || $route->uri() === 'api',
        ));
    }

    public function test_no_admin_routes_are_under_api(): void
    {
        $routes = $this->apiRoutes();
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();

            foreach ($middleware as $name) {
                $name = is_string($name) ? $name : '';
                $this->assertFalse(str_starts_with($name, 'auth:admin'), "{$route->uri()} uses {$name}");
                $this->assertFalse(str_starts_with($name, 'permission:'), "{$route->uri()} uses {$name}");
                $this->assertFalse(str_starts_with($name, 'role:'), "{$route->uri()} uses {$name}");
                $this->assertFalse(str_starts_with($name, 'role_or_permission:'), "{$route->uri()} uses {$name}");
                $this->assertStringNotContainsString('sanctum', $name, "{$route->uri()} uses Sanctum");
            }

            $this->assertStringNotContainsString('admin', $route->uri());
            $this->assertStringNotContainsString('\\Admin\\', (string) $route->getActionName());
        }
    }

    public function test_every_v1_route_is_named_api_v1(): void
    {
        foreach ($this->apiRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/v1/')) {
                $this->assertStringStartsWith('api.v1.', (string) $route->getName(), $route->uri());
            }
        }
    }

    public function test_customer_routes_use_passport_and_public_routes_are_throttled(): void
    {
        foreach ($this->apiRoutes() as $route) {
            $middleware = array_filter($route->gatherMiddleware(), 'is_string');
            $throttled = (bool) array_filter($middleware, fn ($m) => str_starts_with($m, 'throttle:'));
            $this->assertTrue($throttled, "{$route->uri()} has no rate limit");

            foreach ($middleware as $m) {
                if (str_starts_with($m, 'auth')) {
                    $this->assertSame('auth:api', $m, $route->uri());
                }
            }
        }
    }
}
