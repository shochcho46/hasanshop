<?php

namespace Modules\Setting\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Setting\Services\SettingService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias `storefront.open`. When general.site_status = maintenance, storefront requests get a
 * 503 maintenance page (JSON for API clients). Logged-in admins can still preview the shop.
 */
class StorefrontOpen
{
    public function __construct(private readonly SettingService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->settings->get('general.site_status', 'live') !== 'maintenance' || Auth::guard('admin')->check()) {
            return $next($request);
        }

        $message = __('setting::settings.maintenance.message');

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], Response::HTTP_SERVICE_UNAVAILABLE)
                ->header('Retry-After', '600');
        }

        return response()
            ->view('setting::maintenance', [
                'storeName' => (string) $this->settings->get('general.store_name', config('app.name')),
                'message' => $message,
                'phone' => $this->settings->get('general.phone'),
                'favicon' => $this->settings->fileUrl('general.favicon'),
            ], Response::HTTP_SERVICE_UNAVAILABLE)
            ->header('Retry-After', '600');
    }
}
