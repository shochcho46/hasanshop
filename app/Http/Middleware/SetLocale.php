<?php

namespace App\Http\Middleware;

use App\Support\Localization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Web group (storefront, account, auth and admin pages): picks the request locale
 * (see App\Support\Localization) and persists an explicit ?lang=en|bn choice.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Localization::resolveForWeb($request);

        if (Localization::isSupported($request->query(Localization::QUERY))) {
            Localization::persist($request, $locale);
        }

        Localization::apply($locale);

        return $next($request);
    }
}
