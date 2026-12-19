<?php

namespace Modules\Report\Services;

use App\Support\Money;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentMethod;
use Modules\Payment\Models\Payment;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Support\DateBucket;
use Modules\Report\Support\DateRange;

/**
 * Financial reports (CLAUDE.md §8). Every figure is a SQL aggregate over the snapshot columns on
 * orders / order_items / payments / expenses; nothing is recomputed from current product prices.
 *
 * Money is summed in integer paisa (SUM(ROUND(col * 100))) so SQLite and MySQL give identical, exact
 * results, then converted with App\Support\Money. All dates are bound parameters; the only strings
 * placed in SQL are column names chosen in this class.
 *
 * Revenue basis ("delivered in range, minus returned in range"):
 *   + rows of orders whose delivered_at is in the range
 *   − rows of orders whose returned_at is in the range and that had been delivered (delivered_at set)
 * A delivery and a return in the same period cancel out; a return in a later period posts a
 * negative reversal in that later period. Shipped → returned orders were never revenue, so they
 * have nothing to reverse.
 *
 * Every method returns plain arrays of decimal strings ("1200.00") and integers, so results can be
 * cached and serialised safely.
 */
class ReportService
{
    public const CACHE_VERSION_KEY = 'reports.cache_version';

    public const DASHBOARD_TTL_SECONDS = 300;

    /** Plain-English definitions (the source text; the UI and CSV use definitions(), which is translated). */
    public const DEFINITIONS = [
        'total_sales' => 'Sum of the grand total of every order placed in the period, except cancelled orders. This is a booking figure, not money received.',
        'collected' => 'Sum of completed payments (COD collections and verified online payments) whose paid date is in the period. A refunded payment no longer counts.',
        'outstanding_cod' => 'For cash-on-delivery orders delivered in the period and not returned: grand total minus the amount collected so far.',
        'product_revenue' => 'Sum of the item line totals of orders delivered in the period, minus the line totals of delivered orders returned in the period.',
        'product_cost' => 'Sum of the cost snapshot (unit cost × quantity at the time of the order) on the same basis as product revenue.',
        'gross_profit' => 'Product revenue minus product cost.',
        'delivery_income' => 'Sum of the delivery fee charged on orders delivered in the period, minus the fee of delivered orders returned in the period.',
        'delivery_expense' => 'Sum of expenses in the period whose category is marked as a delivery expense (for example Courier). This is the only source of delivery costs.',
        'other_expenses' => 'Sum of all other expenses dated in the period.',
        'net_profit' => 'Gross profit + delivery income − delivery expense − other operating expenses.',
        'total_discounts' => 'Sum of the order discounts (regular price − selling price) on the same basis as product revenue.',
        'returns_reversal' => 'Revenue, cost and delivery fee of delivered orders returned in the period, subtracted from the figures above (shown as negative amounts).',
        'orders' => 'Orders placed in the period, grouped by their current status.',
    ];

    /**
     * The metric definitions in the current language (report::reports.definitions), keyed like DEFINITIONS.
     *
     * @return array<string, string>
     */
    public static function definitions(): array
    {
        $definitions = [];
        foreach (array_keys(self::DEFINITIONS) as $key) {
            $definitions[$key] = __('report::reports.definitions.'.$key);
        }

        return $definitions;
    }

    // ---------------------------------------------------------------------------------------------
    // Summary (profit and loss)
    // ---------------------------------------------------------------------------------------------

    /**
     * Every metric in CLAUDE.md §8 for the period.
     *
     * @return array<string, mixed>
     */
    public function summary(DateRange $range): array
    {
        $status = $this->statusTotals($range);
        $items = $this->itemTotals($range);
        $orders = $this->orderTotals($range);
        $expenses = $this->expenseTotals($range);

        $revenue = $items['d_revenue'] - $items['r_revenue'];
        $cost = $items['d_cost'] - $items['r_cost'];
        $gross = $revenue - $cost;
        $deliveryIncome = $orders['d_fee'] - $orders['r_fee'];
        $discounts = $orders['d_discount'] - $orders['r_discount'];
        $net = $gross + $deliveryIncome - $expenses['delivery'] - $expenses['other'];

        $salesPaisa = 0;
        $counts = ['total' => 0];
        foreach (OrderStatus::cases() as $case) {
            $counts[$case->value] = $status[$case->value]['count'];
            $counts['total'] += $status[$case->value]['count'];
            if ($case !== OrderStatus::Cancelled) {
                $salesPaisa += $status[$case->value]['value'];
            }
        }

        $outstanding = $this->outstandingCodPaisa($range);

        return [
            'range' => $this->rangeInfo($range),
            'orders' => $counts,
            'total_sales' => $this->dec($salesPaisa),
            'collected' => $this->dec($this->collectedPaisa($range)),
            'refunded' => $this->dec($this->refundedPaisa($range)),
            'outstanding_cod' => $this->dec($outstanding['amount']),
            'outstanding_cod_orders' => $outstanding['count'],
            'product_revenue' => $this->dec($revenue),
            'product_cost' => $this->dec($cost),
            'gross_profit' => $this->dec($gross),
            'gross_margin_percent' => Money::ofPaisa($gross)->percentageOf(Money::ofPaisa($revenue)),
            'delivery_income' => $this->dec($deliveryIncome),
            'delivery_expense' => $this->dec($expenses['delivery']),
            'other_expenses' => $this->dec($expenses['other']),
            'net_profit' => $this->dec($net),
            'total_discounts' => $this->dec($discounts),
            'delivered' => [
                'orders' => $orders['d_count'],
                'quantity' => $items['d_qty'],
                'revenue' => $this->dec($items['d_revenue']),
                'cost' => $this->dec($items['d_cost']),
                'delivery_income' => $this->dec($orders['d_fee']),
                'discounts' => $this->dec($orders['d_discount']),
            ],
            'returns_reversal' => [
                'orders' => $orders['r_count'],
                'quantity' => $items['r_qty'],
                'revenue' => $this->dec(-$items['r_revenue']),
                'cost' => $this->dec(-$items['r_cost']),
                'gross_profit' => $this->dec(-($items['r_revenue'] - $items['r_cost'])),
                'delivery_income' => $this->dec(-$orders['r_fee']),
                'discounts' => $this->dec(-$orders['r_discount']),
            ],
        ];
    }

    // ---------------------------------------------------------------------------------------------
    // Sales series
    // ---------------------------------------------------------------------------------------------

    /**
     * Orders, sales, revenue, cost and gross profit per bucket. The database aggregates per day with
     * DATE() (portable); buckets are built in PHP (DateBucket).
     *
     * @return list<array{key: string, label: string, orders: int, sales: string, revenue: string, cost: string, profit: string}>
     */
    public function salesSeries(DateRange $range, string $granularity = 'day'): array
    {
        DateBucket::assertValid($granularity);

        $buckets = [];
        foreach (DateBucket::buckets($range, $granularity) as $key => $label) {
            $buckets[$key] = ['key' => (string) $key, 'label' => $label, 'orders' => 0, 'sales' => 0, 'revenue' => 0, 'cost' => 0];
        }

        // Bookings: non-cancelled orders by placement day.
        $placed = $this->orders()
            ->whereBetween('orders.created_at', [$range->fromString(), $range->toString()])
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('DATE(orders.created_at) as day, COUNT(*) as orders_count, '.$this->sumPaisa('orders.grand_total').' as sales')
            ->groupByRaw('DATE(orders.created_at)')
            ->get();

        foreach ($placed as $row) {
            $key = DateBucket::keyFor((string) $row->day, $granularity);
            if (isset($buckets[$key])) {
                $buckets[$key]['orders'] += (int) $row->orders_count;
                $buckets[$key]['sales'] += $this->paisa($row->sales);
            }
        }

        // Revenue: + delivered day, − return day (only for orders that had been delivered).
        foreach (['delivered_at' => 1, 'returned_at' => -1] as $column => $sign) {
            $rows = $this->items()
                ->whereBetween("orders.{$column}", [$range->fromString(), $range->toString()])
                ->when($sign === -1, fn (Builder $q) => $q->whereNotNull('orders.delivered_at'))
                ->selectRaw("DATE(orders.{$column}) as day, ".$this->sumPaisa('order_items.line_total').' as revenue, '.$this->sumPaisa('order_items.line_cost').' as cost')
                ->groupByRaw("DATE(orders.{$column})")
                ->get();

            foreach ($rows as $row) {
                $key = DateBucket::keyFor((string) $row->day, $granularity);
                if (isset($buckets[$key])) {
                    $buckets[$key]['revenue'] += $sign * $this->paisa($row->revenue);
                    $buckets[$key]['cost'] += $sign * $this->paisa($row->cost);
                }
            }
        }

        return array_values(array_map(fn (array $b): array => [
            'key' => $b['key'],
            'label' => $b['label'],
            'orders' => $b['orders'],
            'sales' => $this->dec($b['sales']),
            'revenue' => $this->dec($b['revenue']),
            'cost' => $this->dec($b['cost']),
            'profit' => $this->dec($b['revenue'] - $b['cost']),
        ], $buckets));
    }

    // ---------------------------------------------------------------------------------------------
    // By product / by category
    // ---------------------------------------------------------------------------------------------

    /**
     * Net quantity, revenue, cost, profit and margin per product on the revenue basis, ordered by
     * revenue. Rows are grouped by product id; items whose product was removed are grouped by the
     * name snapshot.
     *
     * @return list<array{product_id: ?int, name: string, sku: ?string, quantity: int, revenue: string, cost: string, profit: string, margin_percent: int}>
     */
    public function byProduct(DateRange $range): array
    {
        $rows = $this->basisItems($range)
            ->selectRaw('order_items.product_id as product_id, MAX(order_items.product_name) as name, MAX(order_items.sku) as sku')
            ->selectRaw($this->basisColumns($range, [
                'qty' => 'order_items.quantity',
                'revenue' => 'order_items.line_total',
                'cost' => 'order_items.line_cost',
            ]), $this->basisBindings($range, 3))
            ->groupBy('order_items.product_id')
            ->groupByRaw('CASE WHEN order_items.product_id IS NULL THEN order_items.product_name ELSE NULL END')
            ->get();

        return $this->netRows($rows, fn (object $row): array => [
            'product_id' => $row->product_id !== null ? (int) $row->product_id : null,
            'name' => (string) $row->name,
            'sku' => $row->sku !== null ? (string) $row->sku : null,
        ]);
    }

    /**
     * The same figures per category (product → category; products that no longer exist are
     * grouped as "Unknown"). Uses the product's current category: order items do not snapshot it.
     *
     * @return list<array{category_id: ?int, name: string, quantity: int, revenue: string, cost: string, profit: string, margin_percent: int}>
     */
    public function byCategory(DateRange $range): array
    {
        $rows = $this->basisItems($range)
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->selectRaw('categories.id as category_id, MAX(categories.name) as name')
            ->selectRaw($this->basisColumns($range, [
                'qty' => 'order_items.quantity',
                'revenue' => 'order_items.line_total',
                'cost' => 'order_items.line_cost',
            ]), $this->basisBindings($range, 3))
            ->groupBy('categories.id')
            ->get();

        return $this->netRows($rows, fn (object $row): array => [
            'category_id' => $row->category_id !== null ? (int) $row->category_id : null,
            'name' => $row->category_id !== null ? (string) $row->name : __('report::reports.unknown'),
        ]);
    }

    // ---------------------------------------------------------------------------------------------
    // Payments, outstanding, delivery, status, expenses
    // ---------------------------------------------------------------------------------------------

    /**
     * Completed payments with paid_at in the period, by method and by day, plus refunds recorded in
     * the period (a refund flips the payment to "refunded", so it no longer counts as collected).
     *
     * @return array<string, mixed>
     */
    public function paymentCollections(DateRange $range): array
    {
        $base = fn (): Builder => DB::table('payments')
            ->where('payments.status', 'completed')
            ->whereBetween('payments.paid_at', [$range->fromString(), $range->toString()]);

        $byMethod = $base()
            ->selectRaw('payments.method as method, COUNT(*) as payments_count, '.$this->sumPaisa('payments.amount').' as amount')
            ->groupBy('payments.method')
            ->orderBy('payments.method')
            ->get()
            ->map(fn (object $row): array => [
                'method' => (string) $row->method,
                'label' => $this->paymentMethodLabel((string) $row->method),
                'count' => (int) $row->payments_count,
                'amount' => $this->dec($this->paisa($row->amount)),
            ])
            ->sortByDesc(fn (array $row) => Money::of($row['amount'])->toPaisa())
            ->values()
            ->all();

        $byDay = $base()
            ->selectRaw('DATE(payments.paid_at) as day, COUNT(*) as payments_count, '.$this->sumPaisa('payments.amount').' as amount')
            ->groupByRaw('DATE(payments.paid_at)')
            ->orderByRaw('DATE(payments.paid_at)')
            ->get()
            ->map(fn (object $row): array => [
                'date' => (string) $row->day,
                'count' => (int) $row->payments_count,
                'amount' => $this->dec($this->paisa($row->amount)),
            ])
            ->all();

        $total = array_sum(array_map(fn (array $r) => Money::of($r['amount'])->toPaisa(), $byMethod));

        return [
            'range' => $this->rangeInfo($range),
            'total' => $this->dec($total),
            'count' => array_sum(array_column($byMethod, 'count')),
            'refunded' => $this->dec($this->refundedPaisa($range)),
            'by_method' => $byMethod,
            'by_day' => $byDay,
        ];
    }

    /**
     * Delivered orders that are not fully paid (oldest delivery first), with the outstanding amount.
     * Totals cover every such order; the row list is capped at $limit.
     *
     * @return array{rows: list<array<string, mixed>>, count: int, total: string, cod_total: string}
     */
    public function outstanding(int $limit = 500): array
    {
        $base = $this->outstandingQuery();

        $totals = (clone $base)
            ->selectRaw('COUNT(*) as orders_count, '.$this->outstandingExpr().' as amount')
            ->selectRaw('COALESCE(SUM(CASE WHEN orders.payment_method = ? THEN ROUND(orders.grand_total * 100) - ROUND(orders.paid_amount * 100) ELSE 0 END), 0) as cod_amount', [PaymentMethod::Cod->value])
            ->first();

        $rows = (clone $base)
            ->select(['orders.id', 'orders.order_number', 'orders.customer_name', 'orders.customer_phone', 'orders.payment_method',
                'orders.payment_status', 'orders.grand_total', 'orders.paid_amount', 'orders.delivered_at'])
            ->orderBy('orders.delivered_at')
            ->orderBy('orders.id')
            ->limit($limit)
            ->get()
            ->map(fn (object $row): array => $this->outstandingRow($row))
            ->all();

        return [
            'rows' => $rows,
            'count' => (int) ($totals->orders_count ?? 0),
            'total' => $this->dec($this->paisa($totals->amount ?? 0)),
            'cod_total' => $this->dec($this->paisa($totals->cod_amount ?? 0)),
        ];
    }

    /** Every outstanding order, in chunks (for the CSV export). */
    public function eachOutstanding(callable $callback, int $chunk = 500): void
    {
        $this->outstandingQuery()
            ->select(['orders.id', 'orders.order_number', 'orders.customer_name', 'orders.customer_phone', 'orders.payment_method',
                'orders.payment_status', 'orders.grand_total', 'orders.paid_amount', 'orders.delivered_at'])
            ->orderBy('orders.id')
            ->chunk($chunk, function (Collection $rows) use ($callback) {
                foreach ($rows as $row) {
                    $callback($this->outstandingRow($row));
                }
            });
    }

    /**
     * Delivery income against delivery expenses (expense categories flagged is_delivery_expense).
     *
     * @return array<string, mixed>
     */
    public function deliveryExpense(DateRange $range): array
    {
        $orders = $this->orderTotals($range);
        $income = $orders['d_fee'] - $orders['r_fee'];
        $deliveries = $orders['d_count'] - $orders['r_count'];

        $byCategory = array_values(array_filter($this->expensesByCategory($range), fn (array $row) => $row['is_delivery_expense']));
        $expense = array_sum(array_map(fn (array $r) => Money::of($r['amount'])->toPaisa(), $byCategory));

        return [
            'range' => $this->rangeInfo($range),
            'delivered_orders' => $deliveries,
            'delivery_income' => $this->dec($income),
            'delivery_expense' => $this->dec($expense),
            'net' => $this->dec($income - $expense),
            // Integer division with half-up rounding on paisa; no floats.
            'average_expense_per_delivery' => $deliveries > 0 ? $this->dec(intdiv($expense * 2 + $deliveries, $deliveries * 2)) : null,
            'average_income_per_delivery' => $deliveries > 0 ? $this->dec(intdiv($income * 2 + $deliveries, $deliveries * 2)) : null,
            'by_category' => $byCategory,
        ];
    }

    /**
     * Orders placed in the period by current status: count and grand-total value (zeros included).
     *
     * @return array{rows: list<array{status: string, label: string, color: string, count: int, value: string}>, count: int, value: string}
     */
    public function statusReport(DateRange $range): array
    {
        $totals = $this->statusTotals($range);
        $rows = [];
        $count = 0;
        $value = 0;

        foreach (OrderStatus::cases() as $case) {
            $rows[] = [
                'status' => $case->value,
                'label' => $case->label(),
                'color' => $case->color(),
                'count' => $totals[$case->value]['count'],
                'value' => $this->dec($totals[$case->value]['value']),
            ];
            $count += $totals[$case->value]['count'];
            $value += $totals[$case->value]['value'];
        }

        return ['rows' => $rows, 'count' => $count, 'value' => $this->dec($value)];
    }

    /**
     * Expenses dated in the period per category (every category, zeros included).
     *
     * @return list<array{category_id: int, name: string, is_delivery_expense: bool, count: int, amount: string}>
     */
    public function expensesByCategory(DateRange $range): array
    {
        $sums = DB::table('expenses')
            ->whereNull('expenses.deleted_at')
            ->whereBetween('expenses.expense_date', [$range->fromString(), $range->toString()])
            ->selectRaw('expenses.expense_category_id as category_id, COUNT(*) as expenses_count, '.$this->sumPaisa('expenses.amount').' as amount')
            ->groupBy('expenses.expense_category_id')
            ->get()
            ->keyBy('category_id');

        return DB::table('expense_categories')
            ->orderByDesc('is_delivery_expense')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'is_delivery_expense', 'is_active'])
            ->filter(fn (object $c) => (bool) $c->is_active || $sums->has($c->id))
            ->map(fn (object $c): array => [
                'category_id' => (int) $c->id,
                'name' => ExpenseCategory::labelFor($c->slug, (string) $c->name),
                'is_delivery_expense' => (bool) $c->is_delivery_expense,
                'count' => (int) ($sums->get($c->id)->expenses_count ?? 0),
                'amount' => $this->dec($this->paisa($sums->get($c->id)->amount ?? 0)),
            ])
            ->values()
            ->all();
    }

    // ---------------------------------------------------------------------------------------------
    // Dashboard (phase 11)
    // ---------------------------------------------------------------------------------------------

    /**
     * The admin dashboard cards (SPEC P11.1) for the period (default: this month), a 30-day sales /
     * profit series and the top 5 products. Cached for 5 minutes per range; flushCache() (called on
     * order, payment and expense changes) invalidates every cached range at once.
     *
     * @return array<string, mixed>
     */
    public function dashboard(?DateRange $range = null): array
    {
        $range ??= DateRange::thisMonth();
        // Labels (period, chart buckets, category names) are rendered in the current language, so the locale is part of the key.
        $key = 'reports.dashboard.v'.$this->cacheVersion().'.'.app()->getLocale().'.'.$range->key();

        return Cache::remember($key, self::DASHBOARD_TTL_SECONDS, function () use ($range): array {
            $summary = $this->summary($range);

            return [
                'range' => $this->rangeInfo($range),
                'orders' => $summary['orders'],
                'cards' => [
                    'total_sales' => $summary['total_sales'],
                    'collected' => $summary['collected'],
                    'outstanding_cod' => $summary['outstanding_cod'],
                    'product_revenue' => $summary['product_revenue'],
                    'product_cost' => $summary['product_cost'],
                    'delivery_income' => $summary['delivery_income'],
                    'delivery_expense' => $summary['delivery_expense'],
                    'other_expenses' => $summary['other_expenses'],
                    'total_discounts' => $summary['total_discounts'],
                    'gross_profit' => $summary['gross_profit'],
                    'net_profit' => $summary['net_profit'],
                ],
                'series' => $this->salesSeries(DateRange::lastDays(30), 'day'),
                'top_products' => array_slice($this->byProduct($range), 0, 5),
                'generated_at' => now()->toIso8601String(),
            ];
        });
    }

    /** Invalidate every cached dashboard (bumps the version that is part of each cache key). */
    public function flushCache(): void
    {
        Cache::forever(self::CACHE_VERSION_KEY, $this->cacheVersion() + 1);
    }

    private function cacheVersion(): int
    {
        return (int) Cache::get(self::CACHE_VERSION_KEY, 1);
    }

    // ---------------------------------------------------------------------------------------------
    // Aggregate building blocks
    // ---------------------------------------------------------------------------------------------

    /** @return array<string, array{count: int, value: int}> status => count, Σ grand_total paisa */
    private function statusTotals(DateRange $range): array
    {
        $rows = $this->orders()
            ->whereBetween('orders.created_at', [$range->fromString(), $range->toString()])
            ->selectRaw('orders.status as status, COUNT(*) as orders_count, '.$this->sumPaisa('orders.grand_total').' as value')
            ->groupBy('orders.status')
            ->get()
            ->keyBy('status');

        $totals = [];
        foreach (OrderStatus::cases() as $case) {
            $row = $rows->get($case->value);
            $totals[$case->value] = [
                'count' => (int) ($row->orders_count ?? 0),
                'value' => $this->paisa($row->value ?? 0),
            ];
        }

        return $totals;
    }

    /** @return array{d_qty: int, r_qty: int, d_revenue: int, r_revenue: int, d_cost: int, r_cost: int} */
    private function itemTotals(DateRange $range): array
    {
        $row = $this->basisItems($range)
            ->selectRaw($this->basisColumns($range, [
                'qty' => 'order_items.quantity',
                'revenue' => 'order_items.line_total',
                'cost' => 'order_items.line_cost',
            ]), $this->basisBindings($range, 3))
            ->first();

        return [
            'd_qty' => intdiv($this->paisa($row->d_qty ?? 0), 100),
            'r_qty' => intdiv($this->paisa($row->r_qty ?? 0), 100),
            'd_revenue' => $this->paisa($row->d_revenue ?? 0),
            'r_revenue' => $this->paisa($row->r_revenue ?? 0),
            'd_cost' => $this->paisa($row->d_cost ?? 0),
            'r_cost' => $this->paisa($row->r_cost ?? 0),
        ];
    }

    /** @return array{d_count: int, r_count: int, d_fee: int, r_fee: int, d_discount: int, r_discount: int} */
    private function orderTotals(DateRange $range): array
    {
        $row = $this->orders()
            ->where(fn (Builder $q) => $this->whereRevenueBasis($q, $range))
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN orders.delivered_at BETWEEN ? AND ? THEN 1 ELSE 0 END), 0) as d_count, '
                .'COALESCE(SUM(CASE WHEN orders.returned_at BETWEEN ? AND ? AND orders.delivered_at IS NOT NULL THEN 1 ELSE 0 END), 0) as r_count',
                $this->basisBindings($range, 1),
            )
            ->selectRaw($this->basisColumns($range, [
                'fee' => 'orders.delivery_fee',
                'discount' => 'orders.discount_total',
            ]), $this->basisBindings($range, 2))
            ->first();

        return [
            'd_count' => (int) ($row->d_count ?? 0),
            'r_count' => (int) ($row->r_count ?? 0),
            'd_fee' => $this->paisa($row->d_fee ?? 0),
            'r_fee' => $this->paisa($row->r_fee ?? 0),
            'd_discount' => $this->paisa($row->d_discount ?? 0),
            'r_discount' => $this->paisa($row->r_discount ?? 0),
        ];
    }

    /** @return array{delivery: int, other: int} */
    private function expenseTotals(DateRange $range): array
    {
        $row = DB::table('expenses')
            ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
            ->whereNull('expenses.deleted_at')
            ->whereBetween('expenses.expense_date', [$range->fromString(), $range->toString()])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN expense_categories.is_delivery_expense = ? THEN ROUND(expenses.amount * 100) ELSE 0 END), 0) as delivery, '
                .'COALESCE(SUM(CASE WHEN expense_categories.is_delivery_expense = ? THEN 0 ELSE ROUND(expenses.amount * 100) END), 0) as other',
                [true, true],
            )
            ->first();

        return [
            'delivery' => $this->paisa($row->delivery ?? 0),
            'other' => $this->paisa($row->other ?? 0),
        ];
    }

    private function collectedPaisa(DateRange $range): int
    {
        return $this->paisa(DB::table('payments')
            ->where('status', 'completed')
            ->whereBetween('paid_at', [$range->fromString(), $range->toString()])
            ->selectRaw($this->sumPaisa('amount').' as amount')
            ->value('amount'));
    }

    /** Payments marked refunded during the period (the refund time is the row's updated_at). */
    private function refundedPaisa(DateRange $range): int
    {
        return $this->paisa(DB::table('payments')
            ->where('status', 'refunded')
            ->whereBetween('updated_at', [$range->fromString(), $range->toString()])
            ->selectRaw($this->sumPaisa('amount').' as amount')
            ->value('amount'));
    }

    /** @return array{amount: int, count: int} COD orders delivered in the period, still delivered (not returned), not fully collected. */
    private function outstandingCodPaisa(DateRange $range): array
    {
        $row = $this->outstandingQuery()
            ->where('orders.payment_method', PaymentMethod::Cod->value)
            ->whereBetween('orders.delivered_at', [$range->fromString(), $range->toString()])
            ->selectRaw('COUNT(*) as orders_count, '.$this->outstandingExpr().' as amount')
            ->first();

        return ['amount' => $this->paisa($row->amount ?? 0), 'count' => (int) ($row->orders_count ?? 0)];
    }

    private function outstandingQuery(): Builder
    {
        return $this->orders()
            ->where('orders.status', OrderStatus::Delivered->value)
            ->whereColumn('orders.grand_total', '>', 'orders.paid_amount');
    }

    private function outstandingExpr(): string
    {
        return 'COALESCE(SUM(ROUND(orders.grand_total * 100) - ROUND(orders.paid_amount * 100)), 0)';
    }

    /** @return array<string, mixed> */
    private function outstandingRow(object $row): array
    {
        $grand = Money::from((string) $row->grand_total);
        $paid = Money::from((string) $row->paid_amount);

        return [
            'order_id' => (int) $row->id,
            'order_number' => (string) $row->order_number,
            'customer_name' => (string) $row->customer_name,
            'customer_phone' => (string) $row->customer_phone,
            'payment_method' => (string) $row->payment_method,
            'payment_status' => (string) $row->payment_status,
            'grand_total' => $grand->toDecimal(),
            'paid_amount' => $paid->toDecimal(),
            'outstanding' => $grand->subtract($paid)->toDecimal(),
            'delivered_at' => $row->delivered_at !== null ? (string) $row->delivered_at : null,
        ];
    }

    /** Live (not soft-deleted) orders. */
    private function orders(): Builder
    {
        return DB::table('orders')->whereNull('orders.deleted_at');
    }

    /** Order items joined to their (live) order. */
    private function items(): Builder
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereNull('orders.deleted_at');
    }

    /** Order items on the revenue basis (delivered in range, or delivered and returned in range). */
    private function basisItems(DateRange $range): Builder
    {
        return $this->items()->where(fn (Builder $q) => $this->whereRevenueBasis($q, $range));
    }

    private function whereRevenueBasis(Builder $query, DateRange $range): void
    {
        $query->whereBetween('orders.delivered_at', [$range->fromString(), $range->toString()])
            ->orWhere(fn (Builder $r) => $r
                ->whereBetween('orders.returned_at', [$range->fromString(), $range->toString()])
                ->whereNotNull('orders.delivered_at'));
    }

    /**
     * "d_<alias>" (delivered in range) and "r_<alias>" (returned in range) sums for each column, in
     * paisa (×100; quantities are divided back in itemTotals()). Column names come from this class.
     *
     * @param  array<string, string>  $columns  alias => qualified column
     */
    private function basisColumns(DateRange $range, array $columns): string
    {
        $parts = [];
        foreach ($columns as $alias => $column) {
            $parts[] = "COALESCE(SUM(CASE WHEN orders.delivered_at BETWEEN ? AND ? THEN ROUND({$column} * 100) ELSE 0 END), 0) as d_{$alias}";
            $parts[] = "COALESCE(SUM(CASE WHEN orders.returned_at BETWEEN ? AND ? AND orders.delivered_at IS NOT NULL THEN ROUND({$column} * 100) ELSE 0 END), 0) as r_{$alias}";
        }

        return implode(', ', $parts);
    }

    /** @return list<string> the range bounds repeated for $columns columns (two sums each). */
    private function basisBindings(DateRange $range, int $columns): array
    {
        $bindings = [];
        for ($i = 0; $i < $columns * 2; $i++) {
            $bindings[] = $range->fromString();
            $bindings[] = $range->toString();
        }

        return $bindings;
    }

    /**
     * Net (delivered − returned) rows sorted by revenue, highest first.
     *
     * @param  Collection<int, object>  $rows
     * @param  callable(object): array<string, mixed>  $identity
     * @return list<array<string, mixed>>
     */
    private function netRows(Collection $rows, callable $identity): array
    {
        return $rows
            ->map(function (object $row) use ($identity): array {
                $revenue = $this->paisa($row->d_revenue) - $this->paisa($row->r_revenue);
                $cost = $this->paisa($row->d_cost) - $this->paisa($row->r_cost);
                $profit = $revenue - $cost;

                return $identity($row) + [
                    'quantity' => intdiv($this->paisa($row->d_qty) - $this->paisa($row->r_qty), 100),
                    'revenue' => $this->dec($revenue),
                    'cost' => $this->dec($cost),
                    'profit' => $this->dec($profit),
                    'margin_percent' => Money::ofPaisa($profit)->percentageOf(Money::ofPaisa($revenue)),
                    '_sort' => $revenue,
                ];
            })
            ->sortBy([['_sort', 'desc'], ['name', 'asc']])
            ->map(function (array $row): array {
                unset($row['_sort']);

                return $row;
            })
            ->values()
            ->all();
    }

    private function sumPaisa(string $column): string
    {
        return "COALESCE(SUM(ROUND({$column} * 100)), 0)";
    }

    /** A DB aggregate (int, float or numeric string from either driver) to integer paisa. */
    private function paisa(mixed $value): int
    {
        return (int) round((float) ($value ?? 0));
    }

    private function dec(int $paisa): string
    {
        return Money::ofPaisa($paisa)->toDecimal();
    }

    /** @return array{from: string, to: string, label: string, preset: string} */
    private function rangeInfo(DateRange $range): array
    {
        return ['from' => $range->fromDate(), 'to' => $range->toDate(), 'label' => $range->label(), 'preset' => $range->preset];
    }

    private function paymentMethodLabel(string $method): string
    {
        if (Lang::has('report::reports.payment_methods.'.$method)) {
            return __('report::reports.payment_methods.'.$method);
        }

        $labels = class_exists(Payment::class) ? Payment::METHOD_LABELS : [];

        return $labels[$method] ?? ucfirst(str_replace('_', ' ', $method));
    }
}
