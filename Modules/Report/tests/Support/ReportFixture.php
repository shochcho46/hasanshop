<?php

namespace Modules\Report\Tests\Support;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Modules\Category\Models\Category;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Payment\Services\PaymentService;
use Modules\Product\Models\Product;
use Modules\Report\Models\Expense;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Support\DateRange;

/**
 * The deterministic phase 09 fixture, built through the real checkout, state machine and payment
 * services (so the snapshots are exactly what production writes).
 *
 * Products (regular / selling / cost):
 *   P1 "Leather Wallet"  600 / 500 / 300  (category "Accessories")
 *   P2 "Cotton Tee"      200 / 200 / 100  (category "Apparel")
 *   P3 "Socks"            80 /  80 /  50  (category "Apparel")
 * Delivery fee: 80 flat.
 *
 * Orders, all placed on 2026-11-10:
 *   A  P1×2  items 1000, discount 200, cost 600, grand 1080  delivered 11-12, COD collected 1080 on 11-13
 *   B  P2×3  items  600,               cost 300, grand  680  delivered 11-12, COD unpaid
 *   C  P3×1  items   80,               cost  50, grand  160  cancelled 11-11
 *   D  P1×1  items  500, discount 100, cost 300, grand  580  delivered 11-12, returned 11-20
 *   E  P3×2  items  160,               cost 100, grand  240  pending
 * Expenses (2026-11-15): Courier 100 (delivery expense), Marketing 500.
 */
trait ReportFixture
{
    use OrderTestHelpers;

    /** @var array<string, Product> */
    protected array $products = [];

    /** @var array<string, Order> */
    protected array $orders = [];

    protected function november(): DateRange
    {
        return DateRange::month(2026, 11);
    }

    protected function at(string $datetime): void
    {
        Carbon::setTestNow(Carbon::parse($datetime));
    }

    protected function buildFixture(): void
    {
        $this->setting('delivery', 'default_fee', '80.00');
        $this->setting('delivery', 'location_based_enabled', false);

        $accessories = Category::factory()->create(['name' => 'Accessories']);
        $apparel = Category::factory()->create(['name' => 'Apparel']);

        $this->products = [
            'P1' => Product::factory()->for($accessories)->priced('600.00', '500.00', '300.00')->stock(50)->create(['name' => 'Leather Wallet']),
            'P2' => Product::factory()->for($apparel)->priced('200.00', '200.00', '100.00')->stock(50)->create(['name' => 'Cotton Tee']),
            'P3' => Product::factory()->for($apparel)->priced('80.00', '80.00', '50.00')->stock(50)->create(['name' => 'Socks']),
        ];

        $this->at('2026-11-10 10:00:00');
        $this->orders = [
            'A' => $this->placeOrder([[$this->products['P1'], 2]]),
            'B' => $this->placeOrder([[$this->products['P2'], 3]]),
            'C' => $this->placeOrder([[$this->products['P3'], 1]]),
            'D' => $this->placeOrder([[$this->products['P1'], 1]]),
            'E' => $this->placeOrder([[$this->products['P3'], 2]]),
        ];

        $this->at('2026-11-11 09:00:00');
        $this->move($this->orders['C'], OrderStatus::Cancelled);
        foreach (['A', 'B', 'D'] as $key) {
            $this->move($this->orders[$key], OrderStatus::Confirmed);
            $this->move($this->orders[$key], OrderStatus::Shipped);
        }

        $this->at('2026-11-12 15:00:00');
        foreach (['A', 'B', 'D'] as $key) {
            $this->move($this->orders[$key], OrderStatus::Delivered);
        }

        $this->at('2026-11-13 11:00:00');
        app(PaymentService::class)->recordCollection($this->orders['A'], Money::of('1080.00'), now(), $this->reportAdmin(), 'Courier handed over cash');

        $this->at('2026-11-20 12:00:00');
        $this->move($this->orders['D'], OrderStatus::Returned);

        $this->expense('courier', '100.00', '2026-11-15');
        $this->expense('marketing', '500.00', '2026-11-15');

        foreach ($this->orders as $order) {
            $order->refresh();
        }

        $this->at('2026-12-10 10:00:00');
    }

    protected function move(Order $order, OrderStatus $to, array $context = []): Order
    {
        return app(OrderStateMachine::class)->transition($order, $to, Actor::system(), null, $context);
    }

    protected function expense(string $categorySlug, string $amount, string $date): Expense
    {
        return Expense::factory()->create([
            'expense_category_id' => ExpenseCategory::bySlug($categorySlug)->id,
            'amount' => $amount,
            'expense_date' => $date,
        ]);
    }

    protected function reportAdmin(array $permissions = []): Admin
    {
        $admin = Admin::factory()->create();
        if ($permissions !== []) {
            $admin->givePermissionTo($permissions);
        }

        return $admin;
    }
}
