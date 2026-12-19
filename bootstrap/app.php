<?php

use App\ApiResponseTrait;
use App\Http\Middleware\ApiJsonMiddleware;
use App\Http\Middleware\SetApiLocale;
use App\Http\Middleware\SetLocale;
use App\Support\Localization;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Force JSON for API requests (api group only).
        $middleware->api(append: [
            ApiJsonMiddleware::class,
            // Bangla i18n: Accept-Language (bn|en), else the default-language setting.
            SetApiLocale::class,
        ]);

        // Bangla i18n: ?lang= > session > user/admin column > cookie > general.default_locale.
        $middleware->web(append: [
            SetLocale::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // Guests hitting admin pages go to the admin login, everyone else to the storefront login.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*')
            ? route('adminLogin')
            : route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $isApiRequest = fn (Request $request): bool => $request->is('api', 'api/*', 'webhooks/*') || $request->expectsJson();

        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) => $isApiRequest($request));

        // Generic JSON contract (CLAUDE.md §5). Never leaks file, line, trace or SQL unless debugging locally.
        $exceptions->render(function (Throwable $e, Request $request) use ($isApiRequest) {
            // Bangla i18n: unmatched URLs (fallback 404/405) skip the web/api groups and middleware
            // errors (419, 429) are thrown before SetLocale, so resolve the visitor's language here.
            $locale = Localization::applyForException($request);

            if (! $isApiRequest($request)) {
                return null; // Laravel renders resources/views/errors/{status} in $locale.
            }

            $errors = null;
            [$status, $message] = match (true) {
                $e instanceof ValidationException => [$e->status, __('api.validation_failed')],
                $e instanceof AuthenticationException => [401, __('api.unauthenticated')],
                $e instanceof AuthorizationException => [403, __('api.unauthorized')],
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => [404, __('api.not_found')],
                $e instanceof MethodNotAllowedHttpException => [405, __('api.method_not_allowed')],
                $e instanceof ThrottleRequestsException => [429, __('api.too_many_requests')],
                $e instanceof HttpExceptionInterface => [
                    $e->getStatusCode(),
                    $e->getStatusCode() === 403 ? __('api.unauthorized') : ($e->getMessage() !== '' && $e->getStatusCode() < 500 ? $e->getMessage() : __('api.request_failed')),
                ],
                default => [500, __('api.server_error')],
            };

            if ($e instanceof ValidationException) {
                $errors = $e->errors();
            }

            $payload = ApiResponseTrait::buildErrorPayload($message, $errors);

            if ($status >= 500 && config('app.debug') && app()->environment('local')) {
                $payload['debug'] = [
                    'exception' => $e::class,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ];
            }

            $headers = ($e instanceof HttpExceptionInterface ? $e->getHeaders() : []) + ['Content-Language' => $locale];

            return response()->json($payload, $status, $headers);
        });
    })->create();
