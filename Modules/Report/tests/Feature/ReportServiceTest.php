<?php

namespace Modules\Report\Tests\Feature;

use App\Support\Money;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Order\Enums\OrderStatus;
use Modules\Payment\Models\Payment;
use Modules\Payment\Services\PaymentService;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Services\ExpenseService;
use Modules\Report\Services\ReportService;
use Modules\Report\Support\DateRange;
use Modules\Report\Tests\Support\ReportFixture;
use Tests\TestCase;

/** SPEC P18 #16 (returns reverse finance figures) and #19 (profit calculations are correct). */
class ReportServiceTest extends TestCase
{
    use RefreshDatabase, ReportFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->buildFixture();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function reports(): ReportService
    {
        return app(ReportService::class);
    }

    public function test_fixture_snapshots_are_what_the_report_expects(): void
    {
        $a = $this->orders['A'];
        $this->assertSame('1200.00', (string) $a->subtotal);
        $this->assertSame('200.00', (string) $a->discount_total);
        $this->assertSame('1080.00', (string) $a->grand_total);
        $this->assertSame(OrderStatus::Returned, $this->orders['D']->status);
        $this->assertSame(OrderStatus::Cancelled, $this->orders['C']->status);
        $this->assertSame('600.00', (string) $a->items()->first()->line_cost);
    }

    public function test_summary_figures_are_exact(): void
    {
        $s = $this->reports()->summary($this->november());

        // Revenue basis: A 1000 + B 600 + D 500 − D 500 (returned in the same month).
        $this->assertSame('1600.00', $s['product_revenue']);
        $this->assertSame('900.00', $s['product_cost']);
        $this->assertSame('700.00', $s['gross_profit']);
        $this->assertSame(44, $s['gross_margin_percent']);

        $this->assertSame('160.00', $s['delivery_income']); // A + B; D reversed
        $this->assertSame('100.00', $s['delivery_expense']);
        $this->assertSame('500.00', $s['other_expenses']);
        $this->assertSame('260.00', $s['net_profit']); // 700 + 160 − 100 − 500

        $this->assertSame('1080.00', $s['collected']);
        $this->assertSame('680.00', $s['outstanding_cod']);
        $this->assertSame(1, $s['outstanding_cod_orders']);

        // A 1080 + B 680 + D 580 + E 240; cancelled C (160) excluded.
        $this->assertSame('2580.00', $s['total_sales']);
        $this->assertSame('200.00', $s['total_discounts']); // A 200 + D 100 − D 100

        $this->assertSame(
            ['total' => 5, 'pending' => 1, 'confirmed' => 0, 'shipped' => 0, 'delivered' => 2, 'cancelled' => 1, 'returned' => 1],
            $s['orders'],
        );

        $this->assertSame(1, $s['returns_reversal']['orders']);
        $this->assertSame('-500.00', $s['returns_reversal']['revenue']);
        $this->assertSame('-300.00', $s['returns_reversal']['cost']);
        $this->assertSame('-200.00', $s['returns_reversal']['gross_profit']);
        $this->assertSame('-80.00', $s['returns_reversal']['delivery_income']);
        $this->assertSame('-100.00', $s['returns_reversal']['discounts']);
        $this->assertSame('2100.00', $s['delivered']['revenue']);
        $this->assertSame(3, $s['delivered']['orders']);
    }

    public function test_a_period_before_any_activity_is_all_zero(): void
    {
        $s = $this->reports()->summary(DateRange::month(2026, 10));

        foreach (['total_sales', 'collected', 'outstanding_cod', 'product_revenue', 'product_cost', 'gross_profit',
            'delivery_income', 'delivery_expense', 'other_expenses', 'net_profit', 'total_discounts'] as $key) {
            $this->assertSame('0.00', $s[$key], $key);
        }
        $this->assertSame(0, $s['orders']['total']);
    }

    public function test_a_return_in_a_later_month_posts_a_negative_reversal_in_that_month(): void
    {
        // F: P2×1 delivered in November, returned in December.
        $this->at('2026-11-25 10:00:00');
        $f = $this->placeOrder([[$this->products['P2'], 1]]);
        $this->move($f, OrderStatus::Confirmed);
        $this->move($f, OrderStatus::Shipped);
        $this->at('2026-11-26 10:00:00');
        $this->move($f, OrderStatus::Delivered);
        $this->at('2026-12-05 10:00:00');
        $this->move($f, OrderStatus::Returned, ['restock' => true]);
        $this->at('2026-12-10 10:00:00');

        $nov = $this->reports()->summary($this->november());
        $this->assertSame('1800.00', $nov['product_revenue']); // 1600 + 200: still delivered in November
        $this->assertSame('1000.00', $nov['product_cost']);
        $this->assertSame('240.00', $nov['delivery_income']);
        $this->assertSame('2860.00', $nov['total_sales']); // + F 280 (a booking; returns stay in sales)

        $dec = $this->reports()->summary(DateRange::month(2026, 12));
        $this->assertSame('-200.00', $dec['product_revenue']);
        $this->assertSame('-100.00', $dec['product_cost']);
        $this->assertSame('-100.00', $dec['gross_profit']);
        $this->assertSame('-80.00', $dec['delivery_income']);
        $this->assertSame('-180.00', $dec['net_profit']);
        $this->assertSame('-200.00', $dec['returns_reversal']['revenue']);
        $this->assertSame(1, $dec['returns_reversal']['orders']);
        $this->assertSame('0.00', $dec['total_sales']); // nothing placed in December

        // The December series shows the negative bucket on the return day.
        $series = collect($this->reports()->salesSeries(DateRange::month(2026, 12), 'day'))->keyBy('key');
        $this->assertSame('-200.00', $series['2026-12-05']['revenue']);
        $this->assertSame('-100.00', $series['2026-12-05']['profit']);

        // Over both months the return nets out completely.
        $both = $this->reports()->summary(DateRange::between('2026-11-01', '2026-12-31'));
        $this->assertSame('1600.00', $both['product_revenue']);
        $this->assertSame('160.00', $both['delivery_income']);
    }

    public function test_shipped_then_returned_order_has_nothing_to_reverse(): void
    {
        $this->at('2026-11-21 10:00:00');
        $g = $this->placeOrder([[$this->products['P3'], 1]]);
        $this->move($g, OrderStatus::Confirmed);
        $this->move($g, OrderStatus::Shipped);
        $this->move($g, OrderStatus::Returned);

        $s = $this->reports()->summary($this->november());
        $this->assertSame('1600.00', $s['product_revenue']);
        $this->assertSame(1, $s['returns_reversal']['orders']);
    }

    public function test_changing_product_cost_and_price_after_the_fact_does_not_change_the_report(): void
    {
        $before = $this->reports()->summary($this->november());

        $this->products['P1']->update(['cost_price' => '450.00', 'selling_price' => '550.00', 'regular_price' => '700.00']);
        $this->products['P2']->update(['cost_price' => '10.00']);
        $this->setting('delivery', 'default_fee', '150.00');

        $after = $this->reports()->summary($this->november());
        $this->assertSame($before, $after);
        $this->assertSame('900.00', $after['product_cost']);
    }

    public function test_by_product_and_by_category_sum_to_the_summary_revenue(): void
    {
        $range = $this->november();
        $summary = $this->reports()->summary($range);
        $products = $this->reports()->byProduct($range);
        $categories = $this->reports()->byCategory($range);

        $sum = fn (array $rows, string $key) => array_reduce($rows, fn (Money $c, array $r) => $c->add($r[$key]), Money::zero())->toDecimal();

        $this->assertSame($summary['product_revenue'], $sum($products, 'revenue'));
        $this->assertSame($summary['product_cost'], $sum($products, 'cost'));
        $this->assertSame($summary['gross_profit'], $sum($products, 'profit'));
        $this->assertSame($summary['product_revenue'], $sum($categories, 'revenue'));
        $this->assertSame($summary['product_cost'], $sum($categories, 'cost'));

        // Ordered by revenue; P1 nets 1000 (2 sold; 1 delivered and returned), P2 600. P3 had no delivery.
        $this->assertSame(['Leather Wallet', 'Cotton Tee'], array_column($products, 'name'));
        $this->assertSame([2, 3], array_column($products, 'quantity'));
        $this->assertSame(['1000.00', '600.00'], array_column($products, 'revenue'));
        $this->assertSame(['400.00', '300.00'], array_column($products, 'profit'));
        $this->assertSame([40, 50], array_column($products, 'margin_percent'));

        $this->assertSame(['Accessories', 'Apparel'], array_column($categories, 'name'));
        $this->assertSame(['1000.00', '600.00'], array_column($categories, 'revenue'));
    }

    public function test_items_without_a_product_are_grouped_as_unknown(): void
    {
        DB::table('order_items')->where('order_id', $this->orders['B']->id)->update(['product_id' => null]);

        $categories = collect($this->reports()->byCategory($this->november()))->keyBy('name');
        $this->assertSame('600.00', $categories['Unknown']['revenue']);
        $this->assertNull($categories['Unknown']['category_id']);

        $products = collect($this->reports()->byProduct($this->november()))->keyBy('name');
        $this->assertSame('600.00', $products['Cotton Tee']['revenue']);
        $this->assertNull($products['Cotton Tee']['product_id']);
    }

    public function test_sales_series_buckets_add_up_to_the_summary(): void
    {
        $range = $this->november();
        $summary = $this->reports()->summary($range);

        $days = $this->reports()->salesSeries($range, 'day');
        $this->assertCount(30, $days);
        $byDay = collect($days)->keyBy('key');
        $this->assertSame(4, $byDay['2026-11-10']['orders']);
        $this->assertSame('2580.00', $byDay['2026-11-10']['sales']);
        $this->assertSame('2100.00', $byDay['2026-11-12']['revenue']);
        $this->assertSame('-500.00', $byDay['2026-11-20']['revenue']);
        $this->assertSame('-200.00', $byDay['2026-11-20']['profit']);

        foreach (['day', 'week', 'month', 'year'] as $granularity) {
            $series = $this->reports()->salesSeries($range, $granularity);
            $revenue = array_reduce($series, fn (Money $c, array $r) => $c->add($r['revenue']), Money::zero());
            $sales = array_reduce($series, fn (Money $c, array $r) => $c->add($r['sales']), Money::zero());
            $profit = array_reduce($series, fn (Money $c, array $r) => $c->add($r['profit']), Money::zero());
            $this->assertSame($summary['product_revenue'], $revenue->toDecimal(), $granularity);
            $this->assertSame($summary['total_sales'], $sales->toDecimal(), $granularity);
            $this->assertSame($summary['gross_profit'], $profit->toDecimal(), $granularity);
        }

        $this->assertCount(1, $this->reports()->salesSeries($range, 'month'));
        $this->assertSame('Nov 2026', $this->reports()->salesSeries($range, 'month')[0]['label']);
        $this->assertCount(6, $this->reports()->salesSeries($range, 'week')); // Monday weeks: 26 Oct (1 Nov is a Sunday) … 30 Nov
    }

    public function test_status_report_counts_and_values(): void
    {
        $report = collect($this->reports()->statusReport($this->november())['rows'])->keyBy('status');

        $this->assertSame(2, $report['delivered']['count']);
        $this->assertSame('1760.00', $report['delivered']['value']);
        $this->assertSame(1, $report['cancelled']['count']);
        $this->assertSame('160.00', $report['cancelled']['value']);
        $this->assertSame('580.00', $report['returned']['value']);
        $this->assertSame('240.00', $report['pending']['value']);
        $this->assertSame(0, $report['shipped']['count']);
        $this->assertSame(5, $this->reports()->statusReport($this->november())['count']);
    }

    public function test_payment_collections_by_method_and_day_and_refunds(): void
    {
        $p = $this->reports()->paymentCollections($this->november());
        $this->assertSame('1080.00', $p['total']);
        $this->assertSame(1, $p['count']);
        $this->assertSame('cod', $p['by_method'][0]['method']);
        $this->assertSame([['date' => '2026-11-13', 'count' => 1, 'amount' => '1080.00']], $p['by_day']);

        // A refund marked in December drops the payment out of "collected" and shows as refunded in December.
        $this->at('2026-12-02 10:00:00');
        $payment = Payment::query()->firstOrFail();
        app(PaymentService::class)->markRefunded($payment, $this->reportAdmin(), 'Customer complaint');

        $this->assertSame('0.00', $this->reports()->paymentCollections($this->november())['total']);
        $this->assertSame('1080.00', $this->reports()->paymentCollections(DateRange::month(2026, 12))['refunded']);
        $this->assertSame('0.00', $this->reports()->summary($this->november())['collected']);
    }

    public function test_outstanding_lists_delivered_orders_not_fully_paid(): void
    {
        $o = $this->reports()->outstanding();

        $this->assertSame(1, $o['count']);
        $this->assertSame('680.00', $o['total']);
        $this->assertSame('680.00', $o['cod_total']);
        $this->assertSame($this->orders['B']->order_number, $o['rows'][0]['order_number']);
        $this->assertSame('680.00', $o['rows'][0]['outstanding']);

        // A partial collection reduces the amount.
        app(PaymentService::class)->recordCollection($this->orders['B'], Money::of('200.00'), now(), $this->reportAdmin());
        $o = $this->reports()->outstanding();
        $this->assertSame('480.00', $o['total']);
        $this->assertSame('partially_paid', $o['rows'][0]['payment_status']);
    }

    public function test_delivery_expense_report(): void
    {
        $d = $this->reports()->deliveryExpense($this->november());

        $this->assertSame(2, $d['delivered_orders']);
        $this->assertSame('160.00', $d['delivery_income']);
        $this->assertSame('100.00', $d['delivery_expense']);
        $this->assertSame('60.00', $d['net']);
        $this->assertSame('50.00', $d['average_expense_per_delivery']);
        $this->assertSame(['Courier'], array_column($d['by_category'], 'name'));
    }

    public function test_deleted_expenses_and_other_months_do_not_count(): void
    {
        $extra = $this->expense('office', '300.00', '2026-11-30');
        $this->expense('office', '999.00', '2026-12-01');
        $this->assertSame('800.00', $this->reports()->summary($this->november())['other_expenses']);

        app(ExpenseService::class)->delete($extra);
        $this->assertSame('500.00', $this->reports()->summary($this->november())['other_expenses']);
    }

    public function test_a_custom_delivery_category_counts_as_delivery_expense(): void
    {
        $pathao = app(ExpenseService::class)->createCategory(['name' => 'Pathao', 'is_delivery_expense' => true]);
        $this->assertInstanceOf(ExpenseCategory::class, $pathao);
        $this->expense($pathao->slug, '40.00', '2026-11-16');

        $s = $this->reports()->summary($this->november());
        $this->assertSame('140.00', $s['delivery_expense']);
        $this->assertSame('220.00', $s['net_profit']);
    }

    public function test_dashboard_is_cached_and_flushed_by_order_payment_and_expense_changes(): void
    {
        $range = $this->november();
        $first = $this->reports()->dashboard($range);
        $this->assertSame('2580.00', $first['cards']['total_sales']);
        $this->assertSame('260.00', $first['cards']['net_profit']);
        $this->assertSame(5, $first['orders']['total']);
        $this->assertCount(30, $first['series']);
        $this->assertSame('Leather Wallet', $first['top_products'][0]['name']);

        // A direct DB write (no event) is not seen while the cache is warm.
        DB::table('orders')->where('id', $this->orders['E']->id)->update(['grand_total' => '9999.00']);
        $this->assertSame('2580.00', $this->reports()->dashboard($range)['cards']['total_sales']);

        // An order status change flushes it.
        $this->move($this->orders['E'], OrderStatus::Confirmed);
        $this->assertSame('12339.00', $this->reports()->dashboard($range)['cards']['total_sales']);

        // A payment flushes it.
        app(PaymentService::class)->recordCollection($this->orders['B'], Money::of('100.00'), Carbon::parse('2026-11-14 10:00:00'), $this->reportAdmin());
        $this->assertSame('1180.00', $this->reports()->dashboard($range)['cards']['collected']);

        // An expense saved through ExpenseService flushes it.
        app(ExpenseService::class)->create([
            'expense_category_id' => ExpenseCategory::bySlug('office')->id,
            'title' => 'Printer ink',
            'amount' => '60.00',
            'expense_date' => '2026-11-18',
        ]);
        $this->assertSame('560.00', $this->reports()->dashboard($range)['cards']['other_expenses']);

        // And it expires after 5 minutes on its own.
        DB::table('expenses')->update(['amount' => '1.00']);
        $this->travel(6)->minutes();
        $this->assertSame('2.00', $this->reports()->dashboard($range)['cards']['other_expenses']);
    }

    public function test_dashboard_defaults_to_this_month(): void
    {
        $this->at('2026-11-28 10:00:00');
        $dash = $this->reports()->dashboard();
        $this->assertSame('2026-11-01', $dash['range']['from']);
        $this->assertSame('2026-11-30', $dash['range']['to']);
        $this->assertSame('1600.00', $dash['cards']['product_revenue']);
    }
}
