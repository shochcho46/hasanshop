<?php

namespace Modules\Order\Tests\Feature\Admin;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Courier\Models\CourierShipment;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderNote;
use Modules\Order\Models\OrderStatusHistory;
use Modules\Order\Services\OrderService;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Payment\Models\Payment;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Models\InventoryMovement;
use Tests\TestCase;

/**
 * Phase 08: admin order list, detail page, status actions and notes (SPEC P18 #9, #14, #21).
 */
class AdminOrderManagementTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function admin(array $permissions = ['orders.view', 'orders.update', 'orders.cancel', 'orders.export']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    private function moveTo(Order $order, OrderStatus ...$statuses): Order
    {
        foreach ($statuses as $status) {
            app(OrderStateMachine::class)->transition($order, $status, Actor::system());
        }

        return $order->refresh();
    }

    // ---- Access (P18 #21) ----

    public function test_admin_with_orders_view_sees_the_list(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->actingAs($this->admin(['orders.view']), 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($order->customer_name)
            ->assertSee('Pending');
    }

    public function test_admin_without_orders_view_gets_403_and_guest_is_redirected(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->actingAs($this->admin(['products.view']), 'admin')->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($this->admin(['products.view']), 'admin')->get(route('admin.orders.show', $order))->assertForbidden();

        auth('admin')->logout();
        $this->get(route('admin.orders.index'))->assertRedirect(route('adminLogin'));
    }

    public function test_status_actions_need_their_permissions(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);
        $viewer = $this->admin(['orders.view']);

        $this->actingAs($viewer, 'admin')->post(route('admin.orders.confirm', $order), ['delivery_fee' => '80'])->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.orders.cancel', $order), ['reason' => 'Changed mind'])->assertForbidden();
        $this->actingAs($viewer, 'admin')->get(route('admin.orders.export'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.orders.notes.store', $order), ['body' => 'hi'])->assertForbidden();

        // orders.update without orders.cancel cannot cancel.
        $this->actingAs($this->admin(['orders.view', 'orders.update']), 'admin')
            ->post(route('admin.orders.cancel', $order), ['reason' => 'Changed mind'])->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    // ---- Filters ----

    public function test_filters_by_status_phone_search_and_date(): void
    {
        $product = $this->product(stock: 50);
        $a = $this->placeOrder([[$product, 1]], ['name' => 'Alpha Customer', 'phone' => '01711111111']);
        $b = $this->placeOrder([[$product, 1]], ['name' => 'Bravo Customer', 'phone' => '01822222222']);
        $c = $this->placeOrder([[$product, 1]], ['name' => 'Charlie Customer', 'phone' => '01933333333']);
        $this->moveTo($b, OrderStatus::Confirmed);
        Order::whereKey($c->id)->update(['created_at' => now()->subDays(10)]);

        $admin = $this->admin(['orders.view']);

        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['status' => 'confirmed']))
            ->assertOk()->assertSee($b->order_number)->assertDontSee($a->order_number)->assertDontSee($c->order_number);

        // Phone search in another format (+880…) and a partial number.
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['q' => '+880 1711-111111']))
            ->assertOk()->assertSee($a->order_number)->assertDontSee($b->order_number);
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['q' => '22222']))
            ->assertOk()->assertSee($b->order_number)->assertDontSee($a->order_number);

        // Name and order number search.
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['q' => 'charlie']))
            ->assertOk()->assertSee($c->order_number)->assertDontSee($a->order_number);
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['q' => $a->order_number]))
            ->assertOk()->assertSee($a->order_number)->assertDontSee($b->order_number);

        // Date range (created_at).
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['from_date' => now()->subDays(2)->toDateString(), 'to_date' => now()->toDateString()]))
            ->assertOk()->assertSee($a->order_number)->assertSee($b->order_number)->assertDontSee($c->order_number);
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['to_date' => now()->subDays(5)->toDateString()]))
            ->assertOk()->assertSee($c->order_number)->assertDontSee($a->order_number);

        // Payment status filter.
        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['payment_status' => 'paid']))
            ->assertOk()->assertDontSee($a->order_number);

        // Tab counts follow the other filters; filters stay in the pagination/tab links.
        $response = $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['q' => 'Customer']))->assertOk();
        $this->assertSame(['all' => 3, 'pending' => 2, 'confirmed' => 1, 'shipped' => 0, 'delivered' => 0, 'cancelled' => 0, 'returned' => 0], $response->viewData('counts'));
        $response->assertSee('q=Customer&amp;status=confirmed', false);
    }

    public function test_list_shows_courier_status_and_row_actions(): void
    {
        $order = $this->moveTo($this->placeOrder([[$this->product(), 1]]), OrderStatus::Confirmed);
        $shipment = CourierShipment::factory()->booked('hold')->forOrder($order)->create();
        $pending = $this->placeOrder([[$this->product(), 1]]);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee($shipment->tracking_code)
            ->assertSee('On hold')
            ->assertSee(route('admin.orders.show', [$pending, 'action' => 'confirm']), false)
            ->assertSee(route('admin.orders.invoice', $order), false)
            ->assertSee('Export selected');
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $this->actingAs($this->admin(['orders.view']), 'admin')
            ->from(route('admin.orders.index'))
            ->get(route('admin.orders.index', ['status' => 'teleported']))
            ->assertRedirect(route('admin.orders.index'))
            ->assertSessionHasErrors('status');
    }

    // ---- Detail page ----

    public function test_detail_page_shows_items_totals_customer_timeline_and_actions(): void
    {
        $order = $this->placeOrder([[$this->product('1000.00', '800.00'), 2]], ['note' => 'Ring the bell']);
        app(OrderService::class)->addNote($order, $admin = $this->admin(), 'Customer asked for evening delivery');

        $this->actingAs($admin, 'admin')->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($order->items->first()->product_name)
            ->assertSee('tel:'.$order->customer_phone, false)
            ->assertSee('Guest checkout')
            ->assertSee('Ring the bell')
            ->assertSee('Customer asked for evening delivery')
            ->assertSee('Order placed')
            ->assertSee(money($order->grand_total))
            ->assertSee('Confirm order')
            ->assertSee('confirmOrderModal', false)
            ->assertSee('cancelOrderModal', false)
            ->assertSee('Stock for 2 items will be restored')
            ->assertDontSee('returnOrderModal', false)       // not allowed from pending
            ->assertDontSee('deliverOrderModal', false)
            ->assertSee('courier-panel-'.$order->id, false)   // phase 07 panel
            ->assertSee(route('admin.orders.invoice', $order), false);
    }

    public function test_detail_page_hides_actions_the_admin_may_not_use(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->actingAs($this->admin(['orders.view']), 'admin')->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertDontSee('id="confirmOrderModal"', false)
            ->assertDontSee('id="cancelOrderModal"', false)
            ->assertDontSee('Add note');
    }

    // ---- Confirm with a fee override (P18 #9) ----

    public function test_confirm_with_fee_120_updates_total_and_writes_history_with_old_and_new_fee(): void
    {
        $order = $this->placeOrder([[$this->product('1000.00', '800.00'), 1]]);
        $this->assertSame('80.00', (string) $order->delivery_fee);
        $this->assertSame('880.00', (string) $order->grand_total);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.confirm', $order), ['delivery_fee' => '120', 'note' => 'Outside the usual area'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('alert-type', 'success');

        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame('120.00', (string) $order->delivery_fee);
        $this->assertSame('920.00', (string) $order->grand_total);
        $this->assertNotNull($order->confirmed_at);

        $history = OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'confirmed')->sole();
        $this->assertSame('pending', $history->from_status->value);
        $this->assertSame('admin', $history->changed_by_type);
        $this->assertSame($admin->id, $history->changed_by_id);
        $this->assertSame(['old' => '80.00', 'new' => '120.00'], $history->meta['delivery_fee']);
        $this->assertSame(['old' => '880.00', 'new' => '920.00'], $history->meta['grand_total']);
        $this->assertSame('Outside the usual area', $history->note);

        // The timeline shows the fee change with the admin's name.
        $this->actingAs($admin, 'admin')->get(route('admin.orders.show', $order))
            ->assertSee('Pending → Confirmed')
            ->assertSee('Delivery fee ৳80 → ৳120')
            ->assertSee($admin->name);
    }

    public function test_confirm_requires_a_valid_fee(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.confirm', $order), ['delivery_fee' => '-5'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHasErrors('delivery_fee', null, 'orderAction');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_edit_delivery_fee_while_pending_and_refused_once_shipped(): void
    {
        $order = $this->placeOrder([[$this->product('1000.00', '800.00'), 1]]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.delivery-fee', $order), ['delivery_fee' => '60', 'reason' => 'Nearby'])
            ->assertSessionHas('alert-type', 'success');

        $order->refresh();
        $this->assertSame('60.00', (string) $order->delivery_fee);
        $this->assertSame('860.00', (string) $order->grand_total);
        $feeRow = OrderStatusHistory::where('order_id', $order->id)->get()->first(fn ($h) => $h->type() === 'fee_change');
        $this->assertSame(['old' => '80.00', 'new' => '60.00'], $feeRow->meta['delivery_fee']);

        $this->moveTo($order, OrderStatus::Confirmed, OrderStatus::Shipped);

        $this->actingAs($admin, 'admin')->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.delivery-fee', $order), ['delivery_fee' => '200'])
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('alert-type', 'error');

        $this->assertSame('60.00', (string) $order->fresh()->delivery_fee);
    }

    // ---- Invalid transitions (P18 #14) ----

    public function test_invalid_transition_from_the_ui_is_rejected_with_an_error_flash_and_no_change(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);
        $historyCount = OrderStatusHistory::where('order_id', $order->id)->count();

        $this->actingAs($this->admin(), 'admin')
            ->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.deliver', $order))
            ->assertRedirect(route('admin.orders.show', $order))
            ->assertSessionHas('alert-type', 'error')
            ->assertSessionHas('message', 'An order cannot move from Pending to Delivered.');

        $order->refresh();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertNull($order->delivered_at);
        $this->assertSame($historyCount, OrderStatusHistory::where('order_id', $order->id)->count());

        // Return from pending is not allowed either; confirming twice is rejected the second time.
        $this->actingAs($this->admin(), 'admin')->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.return', $order), ['reason' => 'Damaged'])
            ->assertSessionHas('alert-type', 'error');
        $this->actingAs($this->admin(), 'admin')->post(route('admin.orders.confirm', $order), ['delivery_fee' => '80'])->assertSessionHas('alert-type', 'success');
        $this->actingAs($this->admin(), 'admin')->post(route('admin.orders.confirm', $order), ['delivery_fee' => '80'])->assertSessionHas('alert-type', 'error');
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'confirmed')->count());
    }

    // ---- Ship / deliver ----

    public function test_full_flow_confirm_ship_deliver_with_cash_collected(): void
    {
        $order = $this->placeOrder([[$this->product('1000.00', '800.00'), 1]]);
        $admin = $this->admin(['orders.view', 'orders.update', 'payments.collect']);

        $this->actingAs($admin, 'admin')->post(route('admin.orders.confirm', $order), ['delivery_fee' => '80'])->assertSessionHas('alert-type', 'success');
        $this->actingAs($admin, 'admin')->post(route('admin.orders.ship', $order), ['note' => 'Handed to rider'])->assertSessionHas('alert-type', 'success');
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        $this->actingAs($admin, 'admin')->get(route('admin.orders.show', $order))
            ->assertSee('Mark delivered')->assertSee('Cash collected?')->assertDontSee('returnOrderModal', false); // no orders.cancel

        $this->actingAs($admin, 'admin')->post(route('admin.orders.deliver', $order), [
            'collect_payment' => '1',
            'amount' => '880.00',
            'paid_at' => now()->toDateString(),
        ])->assertSessionHas('alert-type', 'success');

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('880.00', (string) $order->paid_amount);
        $this->assertSame(1, Payment::where('order_id', $order->id)->count());
        $this->assertSame($admin->id, Payment::where('order_id', $order->id)->value('collected_by_admin_id'));
    }

    public function test_deliver_without_collection_leaves_the_order_unpaid(): void
    {
        $order = $this->moveTo($this->placeOrder([[$this->product(), 1]]), OrderStatus::Confirmed, OrderStatus::Shipped);

        $this->actingAs($this->admin(), 'admin')->post(route('admin.orders.deliver', $order), ['note' => 'Rider confirmed'])
            ->assertSessionHas('alert-type', 'success');

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(0, Payment::count());
    }

    public function test_deliver_with_an_invalid_collection_changes_nothing(): void
    {
        $order = $this->moveTo($this->placeOrder([[$this->product('1000.00', '800.00'), 1]]), OrderStatus::Confirmed, OrderStatus::Shipped);
        $admin = $this->admin(['orders.view', 'orders.update', 'payments.collect']);

        // More than the outstanding amount: PaymentService rejects it and the delivery is rolled back too.
        $this->actingAs($admin, 'admin')->from(route('admin.orders.show', $order))->post(route('admin.orders.deliver', $order), [
            'collect_payment' => '1', 'amount' => '5000', 'paid_at' => now()->toDateString(),
        ])->assertSessionHas('alert-type', 'error')->assertSessionHasErrors('amount', null, 'orderAction');

        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertSame(0, Payment::count());

        // Without payments.collect the collection is refused before anything changes.
        $this->actingAs($this->admin(['orders.view', 'orders.update']), 'admin')->post(route('admin.orders.deliver', $order), [
            'collect_payment' => '1', 'amount' => '880', 'paid_at' => now()->toDateString(),
        ])->assertSessionHas('alert-type', 'error');
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    // ---- Cancel / return (stock) ----

    public function test_cancel_restores_stock_and_requires_a_reason(): void
    {
        $product = $this->product(stock: 10);
        $order = $this->placeOrder([[$product, 3]]);
        $this->assertSame(7, $product->fresh()->stock_quantity);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->from(route('admin.orders.show', $order))
            ->post(route('admin.orders.cancel', $order), ['reason' => ''])
            ->assertSessionHasErrors('reason', null, 'orderAction');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $this->actingAs($admin, 'admin')->post(route('admin.orders.cancel', $order), ['reason' => 'Customer cancelled by phone'])
            ->assertSessionHas('alert-type', 'success');

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNotNull($order->stock_restored_at);
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::where('product_id', $product->id)->where('type', InventoryMovementType::CancelRestore->value)->count());
        $this->assertSame('Customer cancelled by phone', OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'cancelled')->value('note'));

        // A second cancel is an invalid transition: no second restore.
        $this->actingAs($admin, 'admin')->post(route('admin.orders.cancel', $order), ['reason' => 'Again'])->assertSessionHas('alert-type', 'error');
        $this->assertSame(10, $product->fresh()->stock_quantity);
    }

    public function test_return_with_restock_restores_stock(): void
    {
        $product = $this->product(stock: 10);
        $order = $this->moveTo($this->placeOrder([[$product, 2]]), OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered);
        $this->assertSame(8, $product->fresh()->stock_quantity);

        $this->actingAs($this->admin(), 'admin')->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('id="returnOrderModal"', false)
            ->assertSee('Restock items (2 units)')
            ->assertSee('reverses this order in the financial reports')
            ->assertDontSee('id="cancelOrderModal"', false)
            ->assertDontSee('id="deliveryFeeModal"', false);

        $this->actingAs($this->admin(), 'admin')->post(route('admin.orders.return', $order), ['reason' => 'Wrong size', 'restock' => '1'])
            ->assertSessionHas('alert-type', 'success');

        $order->refresh();
        $this->assertSame(OrderStatus::Returned, $order->status);
        $this->assertSame(10, $product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::where('product_id', $product->id)->where('type', InventoryMovementType::ReturnRestock->value)->count());
    }

    public function test_return_without_restock_does_not_change_stock(): void
    {
        $product = $this->product(stock: 10);
        $order = $this->moveTo($this->placeOrder([[$product, 2]]), OrderStatus::Confirmed, OrderStatus::Shipped);

        $this->actingAs($this->admin(), 'admin')->post(route('admin.orders.return', $order), ['reason' => 'Refused at door'])
            ->assertSessionHas('alert-type', 'success');

        $order->refresh();
        $this->assertSame(OrderStatus::Returned, $order->status);
        $this->assertNull($order->stock_restored_at);
        $this->assertSame(8, $product->fresh()->stock_quantity);
        $this->assertSame(0, InventoryMovement::where('type', InventoryMovementType::ReturnRestock->value)->count());
    }

    // ---- Notes ----

    public function test_admin_can_add_an_internal_note(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->post(route('admin.orders.notes.store', $order), ['body' => '  Call before 5pm  '])
            ->assertRedirect(route('admin.orders.show', $order).'#order-notes');

        $note = OrderNote::sole();
        $this->assertSame('Call before 5pm', $note->body);
        $this->assertSame($admin->id, $note->admin_id);

        $this->actingAs($admin, 'admin')->post(route('admin.orders.notes.store', $order), ['body' => ''])->assertSessionHasErrors('body');
        $this->assertSame(1, OrderNote::count());

        // Notes never reach the public tracking page.
        $this->get(route('shop.track', $order->tracking_token))->assertOk()->assertDontSee('Call before 5pm');
    }

    // ---- Dashboard widget data ----

    public function test_counts_by_status_and_recent_orders(): void
    {
        $product = $this->product(stock: 50);
        $first = $this->placeOrder([[$product, 1]]);
        $second = $this->placeOrder([[$product, 2]]);
        $this->moveTo($first, OrderStatus::Cancelled);

        $counts = app(OrderService::class)->countsByStatus();
        $this->assertSame(2, $counts['all']);
        $this->assertSame(1, $counts['pending']);
        $this->assertSame(1, $counts['cancelled']);
        $this->assertSame(0, $counts['delivered']);

        $recent = app(OrderService::class)->recent(1);
        $this->assertCount(1, $recent);
        $this->assertSame($second->id, $recent->first()->id);
        $this->assertSame(1, $recent->first()->items_count);
    }
}
