<?php

namespace Modules\Order\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Order\Models\Order;
use Modules\Order\Policies\OrderPolicy;
use Modules\Order\Support\EloquentClaimableOrders;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\User\Contracts\ClaimableOrders;
use Tests\TestCase;

class AccountOrdersTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_customer_sees_own_orders_with_items_and_others_get_404(): void
    {
        $user = User::factory()->create(['phone' => '01712345678']);
        $stranger = User::factory()->create();
        $mine = $this->placeOrder([[$this->product(), 2]], [], $user);
        $theirs = $this->placeOrder([[$this->product(), 1]], ['phone' => '01811111111'], $stranger);

        $this->actingAs($user)->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee($mine->order_number)
            ->assertDontSee($theirs->order_number);

        $this->get(route('account.orders.show', $mine->order_number))
            ->assertOk()
            ->assertSee($mine->items->first()->product_name)
            ->assertSee('৳1,680')
            ->assertSee('Cash on delivery')
            ->assertSee($mine->trackingUrl());

        $this->get(route('account.orders.show', $theirs->order_number))->assertNotFound();
    }

    public function test_policy_allows_only_the_owner(): void
    {
        $user = User::factory()->create();
        $order = Order::factory()->forCustomer($user)->create();
        $guest = Order::factory()->create();
        $policy = new OrderPolicy;

        $this->assertTrue($policy->view($user, $order));
        $this->assertFalse($policy->view(User::factory()->create(), $order));
        $this->assertFalse($policy->view($user, $guest));
    }

    public function test_claimable_orders_attaches_only_matching_guest_orders(): void
    {
        $this->assertInstanceOf(EloquentClaimableOrders::class, app(ClaimableOrders::class));

        $user = User::factory()->create(['phone' => '01712345678', 'phone_verified_at' => now()]);
        $other = User::factory()->create();
        $guestA = Order::factory()->phone('01712345678')->create();
        $guestB = Order::factory()->phone('01712345678')->create();
        $owned = Order::factory()->forCustomer($other)->phone('01712345678')->create();
        $differentPhone = Order::factory()->phone('01899999999')->create();

        $claims = app(ClaimableOrders::class);
        $this->assertSame(2, $claims->countGuestOrdersForPhone('+880 1712 345678'));
        $this->assertSame(2, $claims->attachGuestOrdersToCustomer($user, '01712345678'));
        $this->assertSame(0, $claims->attachGuestOrdersToCustomer($user, '01712345678'));

        $this->assertSame($user->id, $guestA->fresh()->customer_id);
        $this->assertSame($user->id, $guestB->fresh()->customer_id);
        $this->assertSame($other->id, $owned->fresh()->customer_id);
        $this->assertNull($differentPhone->fresh()->customer_id);
    }
}
