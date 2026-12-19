<?php

namespace Tests\Feature\Acceptance;

use App\Models\Admin;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Phase 13, SPEC P18 #21: unauthorized users cannot run admin operations.
 *
 * Structural guarantee: every admin/* route, except the sign-in, OTP and password-reset screens,
 * carries auth:admin and a permission:<name>,admin middleware. Then a behavioural sweep: an admin
 * without permissions, a signed-in customer and a guest are all refused on every protected route.
 */
class AdminRouteSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** Admin routes that must stay reachable without a session (sign-in, OTP and password reset). */
    private const PUBLIC_ADMIN_ROUTES = [
        'adminLogin',
        'adminValidateLogin',
        'loadForgetMyPass',
        'findUser',
        'otpLoad',
        'validateOtp',
        'updatePassword',
    ];

    /** Any signed-in admin may sign out, whatever their permissions. */
    private const AUTH_ONLY_ADMIN_ROUTES = ['admin.logout'];

    /** @return list<RoutingRoute> */
    private function adminRoutes(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => $route->uri() === 'admin' || Str::startsWith($route->uri(), 'admin/'))
            ->values()
            ->all();
    }

    /** @return list<RoutingRoute> */
    private function protectedAdminRoutes(): array
    {
        return array_values(array_filter(
            $this->adminRoutes(),
            fn (RoutingRoute $route) => ! in_array($route->getName(), [...self::PUBLIC_ADMIN_ROUTES, ...self::AUTH_ONLY_ADMIN_ROUTES], true),
        ));
    }

    public function test_every_admin_route_has_auth_admin_and_a_permission_middleware(): void
    {
        $routes = $this->protectedAdminRoutes();
        $this->assertGreaterThan(60, count($routes), 'The admin route table looks incomplete.');

        $known = $this->seededPermissionNames();

        $missing = [];
        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $label = implode('|', $route->methods()).' '.$route->uri().' ['.$route->getName().']';

            if (! in_array('auth:admin', $middleware, true)) {
                $missing[] = $label.' has no auth:admin';
            }

            $permissionMiddleware = array_values(array_filter($middleware, fn ($m) => is_string($m) && Str::startsWith($m, 'permission:')));
            if ($permissionMiddleware === []) {
                $missing[] = $label.' has no permission: middleware';

                continue;
            }

            foreach ($permissionMiddleware as $entry) {
                [$names, $guard] = array_pad(explode(',', Str::after($entry, 'permission:'), 2), 2, null);
                if ($guard !== 'admin') {
                    $missing[] = $label.' checks '.$entry.' without the admin guard';
                }
                foreach (explode('|', (string) $names) as $name) {
                    if (! in_array($name, $known, true)) {
                        $missing[] = $label.' checks the unknown permission '.$name;
                    }
                }
            }
        }

        $this->assertSame([], $missing, "Unprotected admin routes:\n".implode("\n", $missing));
    }

    public function test_admin_logout_needs_an_admin_session_and_public_admin_routes_are_the_expected_ones(): void
    {
        $logout = Route::getRoutes()->getByName('admin.logout');
        $this->assertNotNull($logout);
        $this->assertContains('auth:admin', $logout->gatherMiddleware());

        $public = collect($this->adminRoutes())
            ->reject(fn (RoutingRoute $route) => in_array('auth:admin', $route->gatherMiddleware(), true))
            ->map(fn (RoutingRoute $route) => $route->getName())
            ->sort()->values()->all();

        $expected = self::PUBLIC_ADMIN_ROUTES;
        sort($expected);
        $this->assertSame($expected, $public);
    }

    public function test_no_route_outside_admin_uses_the_admin_guard_or_permissions(): void
    {
        $leaks = collect(Route::getRoutes()->getRoutes())
            ->reject(fn (RoutingRoute $route) => $route->uri() === 'admin' || Str::startsWith($route->uri(), 'admin/'))
            ->filter(fn (RoutingRoute $route) => collect($route->gatherMiddleware())
                ->contains(fn ($m) => is_string($m) && ($m === 'auth:admin' || Str::startsWith($m, 'permission:'))))
            ->map(fn (RoutingRoute $route) => $route->uri())
            ->values()->all();

        $this->assertSame([], $leaks, 'Admin-only middleware found outside admin/*: the admin area must live under admin/.');
    }

    public function test_an_admin_without_permissions_is_refused_everywhere(): void
    {
        $this->seed(PermissionSeeder::class);
        $nobody = Admin::factory()->create();

        $failures = [];
        foreach ($this->protectedAdminRoutes() as $route) {
            [$method, $uri] = $this->requestFor($route);
            $status = $this->actingAs($nobody, 'admin')->call($method, $uri)->getStatusCode();

            // Parameterised routes may 404 when the bound record does not exist; both refuse access.
            if (! in_array($status, [403, 404], true)) {
                $failures[] = "{$method} {$uri} → {$status}";
            }
        }

        $this->assertSame([], $failures, "Reachable without permission:\n".implode("\n", $failures));
    }

    public function test_guests_and_signed_in_customers_are_sent_to_the_admin_login(): void
    {
        $customer = User::factory()->create();

        foreach ($this->protectedAdminRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            [$method, $uri] = $this->requestFor($route);

            $this->call($method, $uri)->assertRedirect(route('adminLogin'));
            $this->actingAs($customer, 'web')->call($method, $uri)->assertRedirect(route('adminLogin'));
            auth('web')->logout();
        }
    }

    /** @return array{0: string, 1: string} */
    private function requestFor(RoutingRoute $route): array
    {
        $method = collect($route->methods())->reject(fn ($m) => $m === 'HEAD')->first();
        $uri = '/'.preg_replace_callback('/\{(\w+)\??\}/', fn (array $m) => $this->sampleParameter($route, $m[1]), $route->uri());

        return [$method, $uri];
    }

    /** A value that satisfies the route's where() constraint, so the request reaches the middleware. */
    private function sampleParameter(RoutingRoute $route, string $name): string
    {
        $pattern = $route->wheres[$name] ?? null;
        if ($pattern === null) {
            return '1';
        }

        $candidates = ['1', 'general', ...explode('|', trim($pattern, '()^$'))];
        foreach ($candidates as $candidate) {
            if (preg_match('#^(?:'.$pattern.')$#', $candidate) === 1) {
                return $candidate;
            }
        }

        $this->fail("No sample value for {$route->uri()} parameter {$name} ({$pattern}).");
    }

    /** @return list<string> */
    private function seededPermissionNames(): array
    {
        $this->seed(PermissionSeeder::class);

        return Permission::query()->where('guard_name', 'admin')->pluck('name')->all();
    }
}
