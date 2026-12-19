<?php

namespace Modules\Order\Tests\Feature;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Order\Exceptions\DeliveryFeeChangeNotAllowed;
use Modules\Order\Exceptions\InvalidOrderTransition;
use Modules\Order\Models\OrderStatusHistory;
use Modules\Order\Services\OrderService;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Models\InventoryMovement;
use Tests\TestCase;

class OrderStateMachineTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    private function machine(): OrderStateMachine
    {
        return app(OrderStateMachine::class);
    }

    private function admin(): Admin
    {
        return Admin::factory()->create();
    }

    public function test_allowed_transitions_follow_the_rules(): void
    {
        $this->assertSame([OrderStatus::Confirmed, OrderStatus::Cancelled], OrderStatus::Pending->allowedTransitions());
        $this->assertSame([OrderStatus::Shipped, OrderStatus::Cancelled], OrderStatus::Confirmed->allowedTransitions());
        $this->assertSame([OrderStatus::Delivered, OrderStatus::Returned], OrderStatus::Shipped->allowedTransitions());
        $this->assertSame([OrderStatus::Returned], OrderStatus::Delivered->allowedTransitions());
        $this->assertSame([], OrderStatus::Cancelled->allowedTransitions());
        $this->assertSame([], OrderStatus::Returned->allowedTransitions());
        $this->assertSame('Pending', OrderStatus::Pending->label());
        $this->assertSame('success', OrderStatus::Delivered->color());
    }

    public function test_invalid_transition_pending_to_delivered_throws_and_changes_nothing(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);

        try {
            $this->machine()->transition($order, OrderStatus::Delivered, Actor::system());
            $this->fail('Expected InvalidOrderTransition.');
        } catch (InvalidOrderTransition $e) {
            $this->assertSame(422, $e->getStatusCode());
        }

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertNull($order->fresh()->delivered_at);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->count());
    }

    public function test_full_happy_path_sets_timestamps_and_writes_history(): void
    {
        Event::fake([OrderStatusChanged::class]);
        $admin = $this->admin();
        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->machine()->transition($order, OrderStatus::Confirmed, Actor::admin($admin), 'Called the customer');
        $this->machine()->transition($order, OrderStatus::Shipped, Actor::admin($admin));
        $this->machine()->transition($order, OrderStatus::Delivered, Actor::courier());

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->confirmed_at);
        $this->assertNotNull($order->shipped_at);
        $this->assertNotNull($order->delivered_at);
        // Delivered never implies paid.
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);

        $rows = OrderStatusHistory::where('order_id', $order->id)->orderBy('id')->get();
        $this->assertCount(4, $rows);
        $this->assertSame(OrderStatus::Pending, $rows[1]->from_status);
        $this->assertSame(OrderStatus::Confirmed, $rows[1]->to_status);
        $this->assertSame('admin', $rows[1]->changed_by_type);
        $this->assertSame($admin->id, $rows[1]->changed_by_id);
        $this->assertSame('Called the customer', $rows[1]->note);
        $this->assertSame('courier', $rows[3]->changed_by_type);

        Event::assertDispatchedTimes(OrderStatusChanged::class, 3);
        Event::assertDispatched(OrderStatusChanged::class, fn (OrderStatusChanged $e) => $e->from === OrderStatus::Shipped && $e->to === OrderStatus::Delivered);
    }

    public function test_cancel_restores_stock_exactly_once(): void
    {
        $product = $this->product(stock: 5);
        $order = $this->placeOrder([[$product, 2]]);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertSame(2, (int) $product->fresh()->sold_count);

        $this->machine()->transition($order, OrderStatus::Cancelled, Actor::system(), 'Customer asked');

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertNotNull($order->cancelled_at);
        $this->assertNotNull($order->stock_restored_at);
        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(0, (int) $product->fresh()->sold_count);

        // Running the restore logic again (or cancelling again) cannot double-restore.
        $this->assertFalse(app(OrderService::class)->restoreStock($order, InventoryMovementType::CancelRestore, Actor::system()));
        try {
            $this->machine()->transition($order, OrderStatus::Cancelled, Actor::system());
            $this->fail('A cancelled order cannot be cancelled again.');
        } catch (InvalidOrderTransition) {
        }

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::where('type', 'cancel_restore')->count());
        $this->assertTrue(OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'cancelled')->sole()->meta['stock_restored']);
    }

    public function test_cancel_marks_a_pending_online_payment_failed(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);
        $order->forceFill(['payment_method' => 'online', 'payment_status' => PaymentStatus::Pending])->save();

        $this->machine()->transition($order, OrderStatus::Cancelled, Actor::system());

        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);
    }

    public function test_confirm_with_fee_override_recalculates_grand_total_and_writes_history(): void
    {
        $admin = $this->admin();
        $order = $this->placeOrder([[$this->product('1000.00', '850.50'), 1]]);
        $this->assertSame('930.50', $order->grand_total);

        $this->machine()->transition($order, OrderStatus::Confirmed, Actor::admin($admin), null, [
            'delivery_fee' => Money::of('120.25'),
            'fee_reason' => 'Remote area',
        ]);

        $order->refresh();
        $this->assertSame('120.25', $order->delivery_fee);
        $this->assertSame('970.75', $order->grand_total);

        $history = OrderStatusHistory::where('order_id', $order->id)->where('to_status', 'confirmed')->sole();
        $this->assertSame(['old' => '80.00', 'new' => '120.25'], $history->meta['delivery_fee']);
        $this->assertSame(['old' => '930.50', 'new' => '970.75'], $history->meta['grand_total']);
        $this->assertSame('Remote area', $history->meta['fee_reason']);
    }

    public function test_fee_override_is_only_allowed_while_confirming(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->expectException(\InvalidArgumentException::class);
        $this->machine()->transition($order, OrderStatus::Cancelled, Actor::system(), null, ['delivery_fee' => '10.00']);
    }

    public function test_return_restocks_only_when_asked_and_only_once(): void
    {
        $product = $this->product(stock: 5);
        $a = $this->placeOrder([[$product, 1]]);
        $b = $this->placeOrder([[$product, 1]]);
        $this->assertSame(3, $product->fresh()->stock_quantity);

        foreach ([$a, $b] as $order) {
            $this->machine()->transition($order, OrderStatus::Confirmed, Actor::system());
            $this->machine()->transition($order, OrderStatus::Shipped, Actor::system());
        }

        $this->machine()->transition($a, OrderStatus::Returned, Actor::system());
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->assertNull($a->fresh()->stock_restored_at);

        $this->machine()->transition($b, OrderStatus::Returned, Actor::system(), null, ['restock' => true]);
        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertNotNull($b->fresh()->stock_restored_at);
        $this->assertFalse(app(OrderService::class)->restoreStock($b, InventoryMovementType::ReturnRestock, Actor::system()));
        $this->assertSame(4, $product->fresh()->stock_quantity);
        $this->assertSame(1, InventoryMovement::where('type', 'return_restock')->count());
    }

    public function test_update_delivery_fee_records_a_fee_change_and_is_blocked_after_confirmation(): void
    {
        $admin = $this->admin();
        $orders = app(OrderService::class);
        $order = $this->placeOrder([[$this->product('500.00', '500.00'), 1]]);

        $orders->updateDeliveryFee($order, Money::of('0.00'), Actor::admin($admin), 'Goodwill');
        $this->assertSame('0.00', $order->delivery_fee);
        $this->assertSame('500.00', $order->grand_total);

        $row = OrderStatusHistory::where('order_id', $order->id)->latest('id')->first();
        $this->assertSame(OrderStatus::Pending, $row->from_status);
        $this->assertSame(OrderStatus::Pending, $row->to_status);
        $this->assertSame('fee_change', $row->meta['type']);
        $this->assertSame(['old' => '80.00', 'new' => '0.00'], $row->meta['delivery_fee']);

        $this->machine()->transition($order, OrderStatus::Confirmed, Actor::admin($admin));
        $orders->updateDeliveryFee($order, Money::of('60.00'), Actor::admin($admin));
        $this->assertSame('560.00', $order->fresh()->grand_total);

        $this->machine()->transition($order, OrderStatus::Shipped, Actor::admin($admin));
        $this->expectException(DeliveryFeeChangeNotAllowed::class);
        $orders->updateDeliveryFee($order, Money::of('90.00'), Actor::admin($admin));
    }

    public function test_internal_notes_are_stored(): void
    {
        $admin = $this->admin();
        $order = $this->placeOrder([[$this->product(), 1]]);

        app(OrderService::class)->addNote($order, $admin, '  Fragile  ');

        $this->assertSame('Fragile', $order->notes()->sole()->body);
    }
}
