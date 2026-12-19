<?php

namespace Modules\Setting\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\Services\DeliveryFeeService;
use Modules\Setting\Services\SettingService;
use Modules\Setting\Transformers\PublicSettingsResource;

/**
 * GET api/v1/settings/public. Reachable during maintenance (no storefront.open), so the app can show
 * the maintenance state. The payment methods come from the Payment module's resolver (enabled and
 * configured only) and the zones from DeliveryFeeService (empty when location fees are off).
 */
class PublicSettingsController extends Controller
{
    use ApiResponseTrait;

    public function __invoke(SettingService $settings): JsonResponse
    {
        $methods = interface_exists(PaymentMethodResolver::class) && app()->bound(PaymentMethodResolver::class)
            ? app(PaymentMethodResolver::class)->available()
            : [];

        $zones = class_exists(DeliveryFeeService::class) ? app(DeliveryFeeService::class)->zones() : [];

        return $this->successResponse(new PublicSettingsResource([
            'settings' => $settings->publicSettings(),
            'payment_methods' => $methods,
            'zones' => $zones,
        ]), __('setting::settings.api_loaded'));
    }
}
