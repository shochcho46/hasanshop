<?php

namespace Modules\Order\Support;

use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\Enums\PaymentMethod;
use Modules\Setting\Services\SettingService;

/**
 * Default resolver until the Payment module binds its own:
 * - cod: checkout.cod_enabled
 * - online: checkout.online_payment_enabled AND a gateway is selected AND its credentials are saved.
 */
class SettingsPaymentMethodResolver implements PaymentMethodResolver
{
    /** Secret settings each supported gateway needs before it can take payments. */
    private const GATEWAY_CREDENTIALS = [
        'sslcommerz' => ['payment.sslcommerz_store_id', 'payment.sslcommerz_store_password'],
    ];

    public function __construct(private readonly SettingService $settings) {}

    public function isAvailable(string $method): bool
    {
        return array_key_exists($method, $this->available());
    }

    public function available(): array
    {
        $methods = [];

        if ((bool) $this->settings->get('checkout.cod_enabled', true)) {
            $methods[PaymentMethod::Cod->value] = PaymentMethod::Cod->label();
        }

        if ((bool) $this->settings->get('checkout.online_payment_enabled', false) && $this->gatewayConfigured()) {
            $methods[PaymentMethod::Online->value] = PaymentMethod::Online->label();
        }

        return $methods;
    }

    private function gatewayConfigured(): bool
    {
        $gateway = (string) $this->settings->get('payment.gateway', '');
        $required = self::GATEWAY_CREDENTIALS[$gateway] ?? null;

        if ($required === null) {
            return false;
        }

        foreach ($required as $key) {
            if (! $this->settings->has($key)) {
                return false;
            }
        }

        return true;
    }
}
