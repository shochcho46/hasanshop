<?php

namespace Modules\User\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\TestCase;

/** Parallax upgrade: the account area runs on the storefront shell (no Bootstrap) with live counters. */
class AccountStorefrontShellTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    public function test_every_account_page_uses_the_storefront_shell_without_bootstrap(): void
    {
        $user = User::factory()->create(['name' => 'Nadia Rahman']);
        $order = $this->placeOrder([[$this->product(), 1]], [], $user);
        $this->actingAs($user);

        $pages = [
            route('account.dashboard'),
            route('account.orders.index'),
            route('account.orders.show', $order->order_number),
            route('account.addresses.index'),
            route('account.addresses.create'),
            route('account.profile.edit'),
            route('account.password.edit'),
            route('account.phone.show'),
        ];

        foreach ($pages as $url) {
            $this->get($url)->assertOk()
                ->assertSee('id="sf-config"', false)          // storefront layout (header, tab bar, cart drawer)
                ->assertSee('data-page="account"', false)      // motion layer dispatch key
                ->assertSee('data-acc-nav', false)
                ->assertSee('data-backdrop', false)            // parallax hero
                ->assertDontSee('bootstrap', false)
                ->assertDontSee('bi bi-', false);
        }
    }

    public function test_dashboard_counters_show_orders_in_progress_delivered_and_spent(): void
    {
        $user = User::factory()->create();
        $delivered = $this->placeOrder([[$this->product('1000.00', '800.00'), 2]], [], $user);
        $this->placeOrder([[$this->product(), 1]], [], $user);
        $machine = app(OrderStateMachine::class);
        $machine->transition($delivered, OrderStatus::Confirmed, Actor::system());
        $machine->transition($delivered->fresh(), OrderStatus::Shipped, Actor::system());
        $machine->transition($delivered->fresh(), OrderStatus::Delivered, Actor::system());
        $delivered->refresh();

        $this->actingAs($user)->get(route('account.dashboard'))->assertOk()
            ->assertSeeInOrder(['Orders', '2', 'In progress', '1', 'Delivered', '1', 'Total spent', money($delivered->grand_total)])
            ->assertSee('data-count="'.$delivered->grand_total.'"', false);
    }

    public function test_flash_message_renders_inline_not_as_a_toast(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['message' => 'Address saved.', 'alert-type' => 'success'])
            ->get(route('account.addresses.index'))->assertOk()
            ->assertSee('Address saved.')
            ->assertSee('acc-alert--success', false)
            ->assertDontSee('data-toast', false);
    }
}
