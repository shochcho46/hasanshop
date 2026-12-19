<?php

namespace Modules\Report\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Report\Http\Requests\ReportFilterRequest;
use Modules\Report\Models\Expense;
use Modules\Report\Services\CsvExporter;
use Modules\Report\Services\ReportService;
use Modules\Report\Support\DateBucket;
use Modules\Report\Support\DateRange;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** admin/reports: one tab per report, period presets, charts and CSV exports. */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly CsvExporter $csv,
    ) {}

    public function index(ReportFilterRequest $request): View
    {
        $range = $request->range();
        $tab = $request->tab();
        $granularity = $request->granularity($range);

        $data = match ($tab) {
            'summary' => [
                'summary' => $this->reports->summary($range),
                'series' => $this->reports->salesSeries($range, $granularity),
                'status' => $this->reports->statusReport($range),
                'categories' => $this->reports->byCategory($range),
                'expenses' => $this->reports->expensesByCategory($range),
            ],
            'sales' => ['series' => $this->reports->salesSeries($range, $granularity)],
            'products' => ['rows' => $this->reports->byProduct($range)],
            'categories' => ['rows' => $this->reports->byCategory($range)],
            'payments' => ['payments' => $this->reports->paymentCollections($range)],
            'outstanding' => ['outstanding' => $this->reports->outstanding()],
            'delivery' => ['delivery' => $this->reports->deliveryExpense($range)],
            'status' => ['status' => $this->reports->statusReport($range)],
            'expenses' => ['expenses' => $this->reports->expensesByCategory($range)],
        };

        return view('report::admin.reports.index', $data + [
            'tab' => $tab,
            'tabs' => ReportFilterRequest::tabs(),
            'range' => $range,
            'period' => $request->validated('period') ?? 'month',
            'presets' => DateRange::presets(),
            'granularity' => $granularity,
            'granularities' => DateBucket::granularities(),
            'definitions' => ReportService::definitions(),
            'query' => array_filter([
                'period' => $request->validated('period'),
                'from' => $request->validated('from'),
                'to' => $request->validated('to'),
                'granularity' => $request->validated('granularity'),
            ]),
        ]);
    }

    /** GET admin/reports/export/{report}: the same figures as the tab, as a streamed CSV. */
    public function export(ReportFilterRequest $request, string $report): StreamedResponse
    {
        $range = $request->range();
        $suffix = $report === 'outstanding' ? now()->format('Y-m-d') : $range->fromDate().'_to_'.$range->toDate();
        $filename = "report-{$report}-{$suffix}.csv";

        [$headers, $rows] = match ($report) {
            'summary' => $this->summaryCsv($range),
            'sales' => $this->salesCsv($range, $request->granularity($range)),
            'products' => [
                $this->headers(['product', 'sku', 'qty_sold_net', 'revenue', 'cost', 'profit', 'margin_percent']),
                array_map(fn (array $r) => [$r['name'], $r['sku'], $r['quantity'], $r['revenue'], $r['cost'], $r['profit'], $r['margin_percent']], $this->reports->byProduct($range)),
            ],
            'categories' => [
                $this->headers(['category', 'qty_sold_net', 'revenue', 'cost', 'profit', 'margin_percent']),
                array_map(fn (array $r) => [$r['name'], $r['quantity'], $r['revenue'], $r['cost'], $r['profit'], $r['margin_percent']], $this->reports->byCategory($range)),
            ],
            'payments' => $this->paymentsCsv($range),
            'outstanding' => [
                $this->headers(['order', 'delivered_at', 'customer', 'mobile', 'payment_method', 'payment_status', 'grand_total', 'paid', 'outstanding']),
                fn (callable $write) => $this->reports->eachOutstanding(fn (array $r) => $write([
                    $r['order_number'], $r['delivered_at'], $r['customer_name'], $r['customer_phone'], $r['payment_method'],
                    PaymentStatus::tryFrom($r['payment_status'])?->label() ?? $r['payment_status'],
                    $r['grand_total'], $r['paid_amount'], $r['outstanding'],
                ])),
            ],
            'delivery' => $this->deliveryCsv($range),
            'status' => [
                $this->headers(['status', 'orders', 'value_grand_total']),
                array_map(fn (array $r) => [$r['label'], $r['count'], $r['value']], $this->reports->statusReport($range)['rows']),
            ],
            'expenses' => $this->expensesCsv($range),
        };

        return $this->csv->download($filename, $headers, $rows);
    }

    /** @return array{0: list<string>, 1: list<array<int, mixed>>} */
    private function summaryCsv(DateRange $range): array
    {
        $s = $this->reports->summary($range);
        $d = ReportService::definitions();
        $t = fn (string $key, array $replace = []): string => __('report::csv.'.$key, $replace);

        $rows = [
            [$t('period'), $t('period_range', ['from' => $range->fromDate(), 'to' => $range->toDate()]), ''],
            [$t('total_sales'), $s['total_sales'], $d['total_sales']],
            [$t('collected'), $s['collected'], $d['collected']],
            [$t('refunded'), $s['refunded'], __('report::reports.definitions.refunded_short')],
            [$t('outstanding_cod'), $s['outstanding_cod'], $d['outstanding_cod']],
            [$t('product_revenue'), $s['product_revenue'], $d['product_revenue']],
            [$t('product_cost_cogs'), $s['product_cost'], $d['product_cost']],
            [$t('gross_profit'), $s['gross_profit'], $d['gross_profit']],
            [$t('delivery_income'), $s['delivery_income'], $d['delivery_income']],
            [$t('delivery_expense'), $s['delivery_expense'], $d['delivery_expense']],
            [$t('other_expenses'), $s['other_expenses'], $d['other_expenses']],
            [$t('net_profit'), $s['net_profit'], $d['net_profit']],
            [$t('total_discounts'), $s['total_discounts'], $d['total_discounts']],
            [$t('returns_revenue'), $s['returns_reversal']['revenue'], $d['returns_reversal']],
            [$t('returns_cost'), $s['returns_reversal']['cost'], $d['returns_reversal']],
            [$t('returns_delivery_income'), $s['returns_reversal']['delivery_income'], $d['returns_reversal']],
            [$t('returned_orders'), $s['returns_reversal']['orders'], ''],
        ];

        foreach (OrderStatus::cases() as $case) {
            $rows[] = [$t('orders_placed', ['status' => $case->label()]), $s['orders'][$case->value], $d['orders']];
        }
        $rows[] = [$t('orders_placed_total'), $s['orders']['total'], $d['orders']];

        return [$this->headers(['metric', 'value', 'how_calculated']), $rows];
    }

    /** @return array{0: list<string>, 1: list<array<int, mixed>>} */
    private function salesCsv(DateRange $range, string $granularity): array
    {
        return [
            $this->headers(['period', 'orders_excl_cancelled', 'sales', 'product_revenue', 'product_cost', 'gross_profit']),
            // Period labels stay English (like every CSV value) so spreadsheets can parse them.
            array_map(fn (array $r) => [DateBucket::label($r['key'], $granularity, 'en'), $r['orders'], $r['sales'], $r['revenue'], $r['cost'], $r['profit']], $this->reports->salesSeries($range, $granularity)),
        ];
    }

    /** @return array{0: list<string>, 1: list<array<int, mixed>>} */
    private function paymentsCsv(DateRange $range): array
    {
        $p = $this->reports->paymentCollections($range);
        $rows = [];
        foreach ($p['by_method'] as $r) {
            $rows[] = [__('report::csv.by_method'), $r['label'], $r['count'], $r['amount']];
        }
        foreach ($p['by_day'] as $r) {
            $rows[] = [__('report::csv.by_day'), $r['date'], $r['count'], $r['amount']];
        }
        $rows[] = [__('report::csv.total_collected'), '', $p['count'], $p['total']];
        $rows[] = [__('report::csv.refunded'), '', '', $p['refunded']];

        return [$this->headers(['section', 'method_date', 'payments', 'amount']), $rows];
    }

    /** @return array{0: list<string>, 1: list<array<int, mixed>>} */
    private function deliveryCsv(DateRange $range): array
    {
        $d = $this->reports->deliveryExpense($range);
        $rows = [
            [__('report::csv.delivered_orders'), $d['delivered_orders']],
            [__('report::csv.delivery_income'), $d['delivery_income']],
            [__('report::csv.delivery_expense'), $d['delivery_expense']],
            [__('report::csv.delivery_net'), $d['net']],
            [__('report::csv.average_income'), $d['average_income_per_delivery']],
            [__('report::csv.average_expense'), $d['average_expense_per_delivery']],
        ];
        foreach ($d['by_category'] as $c) {
            $rows[] = [__('report::csv.expense_category', ['name' => $c['name']]), $c['amount']];
        }

        return [$this->headers(['line', 'value']), $rows];
    }

    /** @return array{0: list<string>, 1: callable} every expense in the period, plus category totals */
    private function expensesCsv(DateRange $range): array
    {
        return [
            $this->headers(['date', 'category', 'delivery_expense', 'title', 'amount', 'description', 'recorded_by']),
            function (callable $write) use ($range) {
                Expense::query()
                    ->with(['category:id,name,is_delivery_expense', 'createdBy:id,name'])
                    ->betweenDates($range->fromDate(), $range->toDate())
                    ->orderBy('expense_date')
                    ->orderBy('id')
                    ->chunk(500, function (Collection $expenses) use ($write) {
                        foreach ($expenses as $e) {
                            $write([
                                $e->expense_date->toDateString(),
                                $e->category?->name,
                                (bool) $e->category?->is_delivery_expense,
                                $e->title,
                                $e->money()->toDecimal(),
                                $e->description,
                                $e->createdBy?->name,
                            ]);
                        }
                    });
            },
        ];
    }

    /**
     * CSV column headers in the admin's language (report::csv); the values stay machine-readable.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    private function headers(array $keys): array
    {
        return array_map(fn (string $key): string => __('report::csv.'.$key), $keys);
    }
}
