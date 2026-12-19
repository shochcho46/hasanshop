<?php

namespace Modules\Courier\Tests\Support;

use App\Models\Admin;
use Illuminate\Support\Facades\Http;
use Modules\Courier\Models\CourierAccount;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Setting\Services\SettingService;

trait CourierTestHelpers
{
    protected const API_KEY = 'sf-api-key-SUPERSECRET-123';

    protected const SECRET_KEY = 'sf-secret-key-TOPSECRET-456';

    protected const WEBHOOK_TOKEN = 'webhook-token-abcdefghijklmnop';

    protected const BASE = 'https://portal.packzy.com/api/v1';

    protected function configureSteadfast(bool $enabled = true): void
    {
        $settings = app(SettingService::class);
        $settings->set('courier', 'steadfast_enabled', $enabled);
        $settings->set('courier', 'steadfast_api_key', self::API_KEY);
        $settings->set('courier', 'steadfast_secret_key', self::SECRET_KEY);
        $settings->set('courier', 'webhook_token', self::WEBHOOK_TOKEN);
    }

    protected function confirmedOrder(array $attributes = []): Order
    {
        return Order::factory()->status(OrderStatus::Confirmed)->create($attributes + [
            'customer_name' => 'Rahim Uddin',
            'customer_phone' => '01712345678',
            'customer_address' => 'House 1, Road 2, Dhanmondi, Dhaka',
            'grand_total' => '1080.00',
            'paid_amount' => '0.00',
        ]);
    }

    /** @return array<string, mixed> */
    protected function createOrderReply(Order $order, string $consignmentId = '1424107', string $trackingCode = '15BAEB8A'): array
    {
        return [
            'status' => 200,
            'message' => 'Consignment has been created successfully.',
            'consignment' => [
                'consignment_id' => (int) $consignmentId,
                'invoice' => $order->order_number,
                'tracking_code' => $trackingCode,
                'recipient_name' => $order->customer_name,
                'recipient_phone' => $order->customer_phone,
                'recipient_address' => $order->customer_address,
                'cod_amount' => 1080,
                'status' => 'in_review',
                'note' => null,
                'created_at' => '2026-12-17T10:00:00.000000Z',
                'updated_at' => '2026-12-17T10:00:00.000000Z',
            ],
        ];
    }

    protected function fakeBookingSuccess(Order $order, string $consignmentId = '1424107', string $trackingCode = '15BAEB8A'): void
    {
        Http::fake([
            self::BASE.'/create_order' => Http::response($this->createOrderReply($order, $consignmentId, $trackingCode)),
        ]);
    }

    /** A saved Steadfast courier account with its own keys and webhook token. */
    protected function steadfastAccount(array $attributes = []): CourierAccount
    {
        return CourierAccount::factory()->create($attributes + [
            'name' => 'Steadfast Main',
            'credentials' => ['api_key' => 'acct-api-key-AAAA-1111', 'secret_key' => 'acct-secret-key-BBBB-2222'],
            'webhook_token' => 'acct-webhook-token-CCCCCCCCCCCC',
            'is_default' => true,
        ]);
    }

    protected function courierAdmin(array $permissions = ['courier.view', 'courier.book', 'courier.sync']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }
}
