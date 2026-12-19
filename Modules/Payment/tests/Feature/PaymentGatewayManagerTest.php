<?php

namespace Modules\Payment\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\Models\Order;
use Modules\Payment\Gateways\CashOnDelivery;
use Modules\Payment\Gateways\SslCommerzGateway;
use Modules\Payment\Services\PaymentGatewayManager;
use Modules\Payment\Tests\Support\PaymentTestHelpers;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class PaymentGatewayManagerTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    private function manager(): PaymentGatewayManager
    {
        return app(PaymentGatewayManager::class);
    }

    public function test_the_manager_replaces_the_order_module_resolver(): void
    {
        $this->assertInstanceOf(PaymentGatewayManager::class, app(PaymentMethodResolver::class));
        $this->assertInstanceOf(CashOnDelivery::class, $this->manager()->gateway('cod'));
        $this->assertInstanceOf(SslCommerzGateway::class, $this->manager()->gateway('sslcommerz'));
    }

    public function test_available_hides_cod_when_it_is_disabled(): void
    {
        $this->assertSame(['cod'], array_keys($this->manager()->available()));

        $this->setting('checkout', 'cod_enabled', false);

        $this->assertSame([], $this->manager()->available());
        $this->assertFalse(app(PaymentMethodResolver::class)->isAvailable('cod'));
    }

    public function test_available_hides_online_when_disabled_or_not_configured(): void
    {
        // Configured but switched off.
        $this->configureSslCommerz(onlineEnabled: false);
        $this->assertArrayNotHasKey('online', $this->manager()->available());

        // Switched on and configured.
        $this->setting('checkout', 'online_payment_enabled', true);
        $this->assertArrayHasKey('online', $this->manager()->available());
        $this->assertStringContainsString('SSLCommerz', $this->manager()->available()['online']);

        // Switched on but the store password is missing.
        app(SettingService::class)->forget('payment.sslcommerz_store_password');
        $this->assertFalse($this->manager()->gateway('sslcommerz')->isConfigured());
        $this->assertArrayNotHasKey('online', $this->manager()->available());

        // Switched on, credentials saved, but no gateway selected.
        $this->configureSslCommerz();
        $this->setting('payment', 'gateway', '');
        $this->assertArrayNotHasKey('online', $this->manager()->available());
    }

    public function test_checkout_with_an_unavailable_method_returns_422(): void
    {
        $this->addToSessionCart($this->product(), 1);

        // Online is not configured.
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['payment_method' => 'online']))
            ->assertStatus(422)->assertJsonValidationErrors('payment_method');

        // An unknown method.
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['payment_method' => 'sslcommerz']))
            ->assertStatus(422)->assertJsonValidationErrors('payment_method');

        // COD disabled.
        $this->setting('checkout', 'cod_enabled', false);
        $this->postJson(route('shop.checkout.store'), $this->checkoutPayload(['payment_method' => 'cod']))
            ->assertStatus(422)->assertJsonValidationErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_checkout_page_lists_only_available_methods(): void
    {
        $this->addToSessionCart($this->product(), 1);
        $this->setting('checkout', 'cod_enabled', false);
        $this->configureSslCommerz();

        $this->get(route('shop.checkout'))->assertOk()
            ->assertSee('value="online"', false)
            ->assertDontSee('value="cod"', false);
    }
}
