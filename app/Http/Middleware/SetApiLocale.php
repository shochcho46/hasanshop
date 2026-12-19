<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * API group: the locale follows Accept-Language (bn, bn-BD... => bn; anything else => en).
 * Without the header the admin's default language applies. Adds Content-Language.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Localization::resolveForApi($request);
        Localization::apply($locale);

        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }
}
