<?php

namespace Modules\Order\Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\TestCase;

/** SPEC P18 #5 over the API: a customer sees only their own orders. */
class MyOrdersApiTest extends TestCase
{
    use OrderTestHelpers;
    use RefreshDatabase;

    public function test_unauthenticated_requests_get_401_json(): void
    {
        $this->getJson('/api/v1/my-orders')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.']);

        // Even without Accept: application/json there is no redirect to the login page.
        $this->get('/api/v1/my-orders')->assertUnauthorized()->assertJsonPath('success', false);
        $this->getJson('/api/v1/addresses')->assertUnauthorized();
        $this->putJson('/api/v1/profile', ['name' => 'X'])->assertUnauthorized();
    }

    public function test_my_orders_lists_only_the_customers_orders_with_pagination(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->placeOrder([[$this->product(), 1]], [], $me);
        $this->placeOrder([[$this->product(), 2]], [], $me);
        $theirs = $this->placeOrder([[$this->product(), 1]], [], $other);
        $this->placeOrder([[$this->product(), 1]]); // guest

        Passport::actingAs($me, [], 'api');

        $response = $this->getJson('/api/v1/my-orders?per_page=1')->assertOk();
        $response->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.last_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure(['data' => [['id', 'order_number', 'status', 'payment_status', 'total', 'items_count', 'tracking_url']]]);

        $numbers = collect($this->getJson('/api/v1/my-orders')->json('data'))->pluck('order_number');
        $this->assertCount(2, $numbers);
        $this->assertContains($mine->order_number, $numbers);
        $this->assertNotContains($theirs->order_number, $numbers);

        $this->getJson('/api/v1/my-orders?status=pending')->assertJsonPath('meta.pagination.total', 2);
        $this->getJson('/api/v1/my-orders?status=delivered')->assertJsonPath('meta.pagination.total', 0);
        $this->getJson('/api/v1/my-orders?per_page=500')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    }

    public function test_order_detail_and_tracking_are_owner_only(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->placeOrder([[$this->product(), 2]], [], $me);
        $theirs = $this->placeOrder([[$this->product(), 1]], [], $other);
        $guest = $this->placeOrder([[$this->product(), 1]]);

        Passport::actingAs($me, [], 'api');

        $this->getJson("/api/v1/my-orders/{$mine->id}")
            ->assertOk()
            ->assertJsonPath('data.order_number', $mine->order_number)
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.delivery.phone', '01712345678');

        // By order number too.
        $this->getJson("/api/v1/my-orders/{$mine->order_number}")->assertOk()->assertJsonPath('data.id', $mine->id);

        $this->getJson("/api/v1/my-orders/{$mine->id}/tracking")
            ->assertOk()
            ->assertJsonPath('data.order_number', $mine->order_number)
            ->assertJsonPath('data.timeline.0.status', 'pending');

        foreach ([$theirs, $guest] as $order) {
            $this->getJson("/api/v1/my-orders/{$order->id}")
                ->assertNotFound()
                ->assertExactJson(['success' => false, 'message' => 'Resource not found.']);
            $this->getJson("/api/v1/my-orders/{$order->order_number}")->assertNotFound();
            $this->getJson("/api/v1/my-orders/{$order->id}/tracking")->assertNotFound();
        }

        $this->getJson('/api/v1/my-orders/999999')->assertNotFound();
    }

    public function test_order_payload_has_no_private_or_internal_fields(): void
    {
        $me = User::factory()->create();
        $order = $this->placeOrder([[$this->product(), 1]], [], $me);
        $order->forceFill(['admin_note' => 'VIP secret note', 'ip_address' => '10.9.8.7'])->save();

        Passport::actingAs($me, [], 'api');

        $json = $this->getJson("/api/v1/my-orders/{$order->id}")->assertOk()->getContent();

        foreach (['cost', 'admin_note', 'VIP secret note', '10.9.8.7', 'ip_address', 'user_agent', 'idempotency_key'] as $needle) {
            $this->assertStringNotContainsString($needle, $json);
        }
    }
}
