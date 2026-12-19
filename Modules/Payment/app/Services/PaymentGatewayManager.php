<?php

namespace Modules\Payment\Services;

use Closure;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Models\Order;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Gateways\CashOnDelivery;
use Modules\Payment\Gateways\SslCommerzGateway;
use Modules\Setting\Services\SettingService;

/**
 * Registry of payment drivers and the checkout's source of available methods.
 *
 * Checkout methods (orders.payment_method): "cod" and "online". "online" is served by the gateway
 * selected in payment.gateway. A method is available only when it is enabled in settings AND its
 * driver is configured:
 * - cod: checkout.cod_enabled
 * - online: checkout.online_payment_enabled AND payment.gateway names a registered online driver
 *   whose credentials are saved.
 *
 * Add a gateway (bKash, Nagad, ...): extend('bkash', fn ($app) => new BkashGateway(...)) and add it to
 * the payment.gateway select in the Setting module.
 */
class PaymentGatewayManager implements PaymentMethodResolver
{
    /** @var array<string, Closure|PaymentGateway> */
    private array $drivers = [];

    public function __construct(
        private readonly Container $container,
        private readonly SettingService $settings,
    ) {
        $this->extend(CashOnDelivery::ID, fn (Container $app) => $app->make(CashOnDelivery::class));
        $this->extend(SslCommerzGateway::ID, fn (Container $app) => $app->make(SslCommerzGateway::class));
    }

    public function extend(string $id, Closure $factory): void
    {
        $this->drivers[$id] = $factory;
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->drivers);
    }

    public function gateway(string $id): PaymentGateway
    {
        if (! $this->has($id)) {
            throw new InvalidArgumentException("Payment gateway [{$id}] is not registered.");
        }

        $driver = $this->drivers[$id];

        if ($driver instanceof Closure) {
            $driver = $this->drivers[$id] = $driver($this->container);
        }

        return $driver;
    }

    /** @return array<string, PaymentGateway> */
    public function all(): array
    {
        $all = [];
        foreach (array_keys($this->drivers) as $id) {
            $all[$id] = $this->gateway($id);
        }

        return $all;
    }

    public function codEnabled(): bool
    {
        return (bool) $this->settings->get('checkout.cod_enabled', true);
    }

    public function onlineEnabled(): bool
    {
        return (bool) $this->settings->get('checkout.online_payment_enabled', false);
    }

    /** The gateway selected in settings, if it is a registered online driver (configured or not). */
    public function selectedOnlineGateway(): ?PaymentGateway
    {
        $id = (string) $this->settings->get('payment.gateway', '');

        if ($id === '' || ! $this->has($id)) {
            return null;
        }

        $gateway = $this->gateway($id);

        return $gateway->isOnline() ? $gateway : null;
    }

    /** The online gateway checkout may use right now: enabled, selected and configured. */
    public function onlineGateway(): ?PaymentGateway
    {
        if (! $this->onlineEnabled()) {
            return null;
        }

        $gateway = $this->selectedOnlineGateway();

        return $gateway !== null && $gateway->isConfigured() ? $gateway : null;
    }

    public function isAvailable(string $method): bool
    {
        return array_key_exists($method, $this->available());
    }

    public function available(): array
    {
        $methods = [];

        if ($this->codEnabled() && $this->gateway(CashOnDelivery::ID)->isConfigured()) {
            $methods[PaymentMethod::Cod->value] = PaymentMethod::Cod->label();
        }

        $online = $this->onlineGateway();
        if ($online !== null) {
            $methods[PaymentMethod::Online->value] = PaymentMethod::Online->label().' ('.$online->label().')';
        }

        return $methods;
    }

    /**
     * The driver that takes the order's money: COD for "cod"; the selected online gateway for "online"
     * (null when it is no longer available).
     */
    public function forOrder(Order $order): ?PaymentGateway
    {
        return match ($order->payment_method) {
            PaymentMethod::Cod->value => $this->gateway(CashOnDelivery::ID),
            PaymentMethod::Online->value => $this->onlineGateway(),
            default => $this->has($order->payment_method) ? $this->gateway($order->payment_method) : null,
        };
    }
}
