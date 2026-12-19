<?php

namespace Modules\User\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Courier\Models\CourierShipment;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\User\Models\CustomerAddress;
use Tests\TestCase;

/** Phase 11: the restyled customer account pages. */
class AccountDashboardPagesTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_every_account_page_renders_for_the_owner(): void
    {
        $user = User::factory()->create(['name' => 'Sadia Islam', 'phone' => '01712345678']);
        CustomerAddress::factory()->for($user)->default()->create(['address_line' => 'House 7, Road 2, Banani']);
        $order = $this->placeOrder([[$this->product(), 1]], [], $user);

        $this->actingAs($user);

        $this->get(route('account.dashboard'))->assertOk()
            ->assertSee('Sadia Islam')
            ->assertSee('Latest order')
            ->assertSee($order->order_number)
            ->assertSee('House 7, Road 2, Banani')
            ->assertSee('Order progress')
            ->assertDontSee('adminlte', false);

        $this->get(route('account.orders.index'))->assertOk()->assertSee($order->order_number)->assertSee('Placed');
        $this->get(route('account.orders.show', $order->order_number))->assertOk()
            ->assertSee($order->items->first()->product_name)
            ->assertSee(money($order->grand_total))
            ->assertSee('Courier details appear here');
        $this->get(route('account.addresses.index'))->assertOk()->assertSee('House 7, Road 2, Banani');
        $this->get(route('account.addresses.create'))->assertOk();
        $this->get(route('account.profile.edit'))->assertOk()->assertSee('Sadia Islam');
        $this->get(route('account.password.edit'))->assertOk()->assertSee('Current password');
        $this->get(route('account.phone.show'))->assertOk();
    }

    public function test_another_customers_order_detail_is_not_reachable(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $order = $this->placeOrder([[$this->product(), 1]], [], $owner);

        $this->actingAs($intruder)->get(route('account.orders.show', $order->order_number))->assertNotFound();
        $this->actingAs($intruder)->get(route('account.orders.index'))->assertOk()->assertDontSee($order->order_number);
        $this->actingAs($intruder)->get(route('account.dashboard'))->assertOk()->assertDontSee($order->order_number);
    }

    public function test_order_detail_shows_the_courier_link_and_the_timeline(): void
    {
        $user = User::factory()->create();
        $order = $this->placeOrder([[$this->product(), 1]], [], $user);
        app(OrderStateMachine::class)->transition($order, OrderStatus::Confirmed, Actor::system());
        app(OrderStateMachine::class)->transition($order->fresh(), OrderStatus::Shipped, Actor::system());
        $shipment = CourierShipment::factory()->forOrder($order)->booked('in_review')->create();

        $this->actingAs($user)->get(route('account.orders.show', $order->order_number))
            ->assertOk()
            ->assertSee($shipment->tracking_code)
            ->assertSee($shipment->trackingUrl(), false)
            ->assertSee('Shipped');
    }

    public function test_cancelled_order_card_shows_the_stop(): void
    {
        $user = User::factory()->create();
        $order = $this->placeOrder([[$this->product(), 1]], [], $user);
        app(OrderStateMachine::class)->transition($order, OrderStatus::Cancelled, Actor::system());

        $this->actingAs($user)->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee('class="stopped"', false)
            ->assertSee('Cancelled');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('account.dashboard'))->assertRedirect(route('login'));
    }
}
