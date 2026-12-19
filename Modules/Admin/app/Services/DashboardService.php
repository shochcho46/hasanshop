<?php

namespace Modules\Admin\Services;

use App\Models\Admin;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Models\CourierShipment;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use Modules\Product\Models\Product;
use Modules\Report\Services\ReportService;
use Modules\Report\Support\DateRange;

/**
 * Builds everything the admin dashboard (admin.dashboard) renders, so the Blade view runs no
 * queries. Financial figures come only from ReportService::dashboard() (CLAUDE.md §8); order widgets
 * from OrderService; the "needs attention" lists are read-only lookups on other modules' models.
 * Each widget is computed only when the admin has the permission to see it.
 */
class DashboardService
{
    public const PERIODS = [
        'today' => 'Today',
        '7d' => '7 days',
        'month' => 'This month',
        'year' => 'This year',
    ];

    public const DEFAULT_PERIOD = 'month';

    /** Delivered COD orders still unpaid after this many days are flagged. */
    public const STALE_COD_DAYS = 7;

    public const ATTENTION_LIMIT = 5;

    public const ORDER_DEFINITIONS = [
        'total' => 'Orders placed in the period, whatever their status now.',
        'pending' => 'Orders placed in the period that are still waiting for confirmation.',
        'confirmed' => 'Orders placed in the period that are confirmed but not shipped yet.',
        'shipped' => 'Orders placed in the period that are with the courier now.',
        'delivered' => 'Orders placed in the period that have been delivered (delivered is not the same as paid).',
        'cancelled' => 'Orders placed in the period that were cancelled. They are excluded from sales.',
    ];

    public function __construct(
        private readonly ReportService $reports,
        private readonly OrderService $orders,
    ) {}

    /**
     * Period switcher labels in the current language (keys as in PERIODS).
     *
     * @return array<string, string>
     */
    public static function periodLabels(): array
    {
        return collect(self::PERIODS)->mapWithKeys(fn (string $label, string $key): array => [$key => __('admin::dashboard.periods.'.$key)])->all();
    }

    public static function normalizePeriod(?string $period): string
    {
        return array_key_exists((string) $period, self::PERIODS) ? (string) $period : self::DEFAULT_PERIOD;
    }

    public static function rangeFor(string $period): DateRange
    {
        return match (self::normalizePeriod($period)) {
            'today' => DateRange::today(),
            '7d' => DateRange::lastDays(7),
            'year' => DateRange::thisYear(),
            default => DateRange::thisMonth(),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Admin $admin, ?string $period = null): array
    {
        $period = self::normalizePeriod($period);
        $range = self::rangeFor($period);
        $report = $this->reports->dashboard($range);

        $canOrders = $admin->can('orders.view');

        return [
            'period' => $period,
            'periods' => self::periodLabels(),
            'range' => $range,
            'report' => $report,
            'orderCards' => $this->orderCards($report['orders'] ?? []),
            'moneyCards' => $this->moneyCards($report['cards'] ?? []),
            'profitCards' => $this->profitCards($report['cards'] ?? []),
            'charts' => $this->charts($report),
            'hasActivity' => (int) ($report['orders']['total'] ?? 0) > 0 || $this->seriesHasData($report['series'] ?? []),
            'attention' => [
                'pending' => $canOrders ? $this->pendingOrders() : null,
                'lowStock' => $admin->can('inventory.view') ? $this->lowStock() : null,
                'failedShipments' => $admin->can('courier.view') ? $this->failedShipments() : null,
                'staleCod' => $canOrders ? $this->staleCod() : null,
            ],
            'recentOrders' => $canOrders ? $this->orders->recent(8) : null,
            'allTimeCounts' => $canOrders ? $this->orders->countsByStatus() : null,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function orderCards(array $orders): array
    {
        $cards = [
            ['key' => 'total', 'title' => 'Total orders', 'icon' => 'bi bi-receipt', 'variant' => 'primary', 'status' => null],
            ['key' => 'pending', 'title' => 'Pending', 'icon' => 'bi bi-hourglass-split', 'variant' => 'warning', 'status' => OrderStatus::Pending->value],
            ['key' => 'confirmed', 'title' => 'Confirmed', 'icon' => 'bi bi-check2-circle', 'variant' => 'info', 'status' => OrderStatus::Confirmed->value],
            ['key' => 'shipped', 'title' => 'Shipped', 'icon' => 'bi bi-truck', 'variant' => 'primary', 'status' => OrderStatus::Shipped->value],
            ['key' => 'delivered', 'title' => 'Delivered', 'icon' => 'bi bi-box2-heart', 'variant' => 'success', 'status' => OrderStatus::Delivered->value],
            ['key' => 'cancelled', 'title' => 'Cancelled', 'icon' => 'bi bi-x-circle', 'variant' => 'secondary', 'status' => OrderStatus::Cancelled->value],
        ];

        return array_map(fn (array $card): array => array_merge($card, [
            'value' => localized_number((int) ($orders[$card['key']] ?? 0)),
            'raw' => (int) ($orders[$card['key']] ?? 0),
            'title' => __('admin::dashboard.cards.'.$card['key']),
            'info' => __('admin::dashboard.definitions.'.$card['key']),
        ]), $cards);
    }

    /** @return list<array<string, mixed>> */
    private function moneyCards(array $cards): array
    {
        return $this->moneyCardList($cards, [
            ['key' => 'total_sales', 'title' => 'Total sales', 'icon' => 'bi bi-graph-up-arrow', 'variant' => 'primary'],
            ['key' => 'collected', 'title' => 'Collected', 'icon' => 'bi bi-cash-coin', 'variant' => 'success'],
            ['key' => 'outstanding_cod', 'title' => 'Outstanding COD', 'icon' => 'bi bi-hourglass-bottom', 'variant' => 'warning'],
            ['key' => 'total_discounts', 'title' => 'Discounts', 'icon' => 'bi bi-percent', 'variant' => 'info'],
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function profitCards(array $cards): array
    {
        return $this->moneyCardList($cards, [
            ['key' => 'product_cost', 'title' => 'Product cost', 'icon' => 'bi bi-box-seam', 'variant' => 'secondary'],
            ['key' => 'delivery_income', 'title' => 'Delivery income', 'icon' => 'bi bi-truck', 'variant' => 'info'],
            ['key' => 'gross_profit', 'title' => 'Gross profit', 'icon' => 'bi bi-bar-chart-line', 'variant' => 'success'],
            ['key' => 'net_profit', 'title' => 'Net profit', 'icon' => 'bi bi-trophy', 'variant' => 'primary'],
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function moneyCardList(array $cards, array $definitions): array
    {
        return array_map(function (array $card) use ($cards): array {
            $amount = (string) ($cards[$card['key']] ?? '0.00');

            return array_merge($card, [
                'title' => __('admin::dashboard.cards.'.$card['key']),
                'amount' => $amount,
                'value' => money($amount),
                'negative' => Money::of($amount)->isNegative(),
                'info' => __('admin::dashboard.definitions.'.$card['key']),
            ]);
        }, $definitions);
    }

    /**
     * Chart payloads (plain arrays, JSON-encoded by the view). Amounts are decimal strings converted
     * to numbers for plotting only.
     *
     * @return array<string, mixed>
     */
    private function charts(array $report): array
    {
        $series = $report['series'] ?? [];
        $statusCounts = $report['orders'] ?? [];
        $top = $report['top_products'] ?? [];

        $statusLabels = [];
        $statusValues = [];
        foreach (OrderStatus::cases() as $status) {
            $statusLabels[] = $status->label();
            $statusValues[] = (int) ($statusCounts[$status->value] ?? 0);
        }

        return [
            'sales' => [
                'categories' => array_column($series, 'label'),
                'sales' => array_map(fn (array $row): float => (float) $row['sales'], $series),
                'profit' => array_map(fn (array $row): float => (float) $row['profit'], $series),
                'hasData' => $this->seriesHasData($series),
            ],
            'status' => [
                'labels' => $statusLabels,
                'values' => $statusValues,
                'hasData' => array_sum($statusValues) > 0,
            ],
            'top' => [
                'labels' => array_map(fn (array $row): string => (string) $row['name'], $top),
                'revenue' => array_map(fn (array $row): float => (float) $row['revenue'], $top),
                'quantity' => array_map(fn (array $row): int => (int) $row['quantity'], $top),
                'hasData' => $top !== [],
            ],
        ];
    }

    private function seriesHasData(array $series): bool
    {
        foreach ($series as $row) {
            if ((int) ($row['orders'] ?? 0) > 0 || ! Money::of($row['revenue'] ?? '0')->isZero() || ! Money::of($row['sales'] ?? '0')->isZero()) {
                return true;
            }
        }

        return false;
    }

    /** @return array{count: int, items: Collection<int, Order>} */
    private function pendingOrders(): array
    {
        $count = (int) ($this->orders->countsByStatus()[OrderStatus::Pending->value] ?? 0);

        $items = $count === 0 ? collect() : Order::query()
            ->status(OrderStatus::Pending)
            ->select(['id', 'order_number', 'customer_name', 'customer_phone', 'grand_total', 'payment_method', 'created_at'])
            ->oldest('created_at')
            ->oldest('id')
            ->limit(self::ATTENTION_LIMIT)
            ->get();

        return ['count' => $count, 'items' => $items];
    }

    /** @return array{count: int, outOfStock: int, items: Collection<int, Product>}|null */
    private function lowStock(): ?array
    {
        if (! class_exists(Product::class)) {
            return null;
        }

        $low = Product::query()->stockState('low_stock');
        $count = (clone $low)->count();
        $outOfStock = Product::query()->stockState('out_of_stock')->count();

        $items = ($count + $outOfStock) === 0 ? collect() : Product::query()
            ->where(fn ($q) => $q->where(fn ($low) => $low->stockState('low_stock'))
                ->orWhere(fn ($out) => $out->stockState('out_of_stock')))
            ->select(['id', 'name', 'name_bn', 'sku', 'stock_quantity', 'low_stock_threshold'])
            ->orderBy('stock_quantity')
            ->orderBy('name')
            ->limit(self::ATTENTION_LIMIT)
            ->get();

        return ['count' => $count, 'outOfStock' => $outOfStock, 'items' => $items];
    }

    /** @return array{count: int, items: Collection<int, CourierShipment>}|null */
    private function failedShipments(): ?array
    {
        if (! class_exists(CourierShipment::class)) {
            return null;
        }

        $base = CourierShipment::query()->where('status', ShipmentStatus::Failed->value);
        $count = (clone $base)->count();

        $items = $count === 0 ? collect() : $base
            ->with('order:id,order_number,customer_name')
            ->latest('updated_at')
            ->limit(self::ATTENTION_LIMIT)
            ->get(['id', 'order_id', 'provider', 'last_error', 'attempts', 'updated_at']);

        return ['count' => $count, 'items' => $items];
    }

    /**
     * Delivered COD orders (not returned) with money still to collect, delivered more than
     * STALE_COD_DAYS days ago. Amounts in integer paisa, summed in SQL like ReportService.
     *
     * @return array{count: int, total: string, items: Collection<int, Order>}
     */
    private function staleCod(): array
    {
        $cutoff = CarbonImmutable::now(DateRange::timezone())->subDays(self::STALE_COD_DAYS)->format('Y-m-d H:i:s');

        $base = Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->where('payment_method', PaymentMethod::Cod->value)
            ->whereNotNull('delivered_at')
            ->where('delivered_at', '<', $cutoff)
            ->whereColumn('grand_total', '>', 'paid_amount');

        $totals = (clone $base)->toBase()
            ->selectRaw('COUNT(*) as orders_count, COALESCE(SUM(ROUND(grand_total * 100) - ROUND(paid_amount * 100)), 0) as due')
            ->first();

        $count = (int) ($totals->orders_count ?? 0);

        $items = $count === 0 ? collect() : $base
            ->select(['id', 'order_number', 'customer_name', 'grand_total', 'paid_amount', 'delivered_at'])
            ->oldest('delivered_at')
            ->limit(self::ATTENTION_LIMIT)
            ->get();

        return [
            'count' => $count,
            'total' => Money::ofPaisa((int) ($totals->due ?? 0))->toDecimal(),
            'items' => $items,
        ];
    }
}
