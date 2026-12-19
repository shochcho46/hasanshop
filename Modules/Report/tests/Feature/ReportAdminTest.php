<?php

namespace Modules\Report\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Report\Services\CsvExporter;
use Modules\Report\Tests\Support\ReportFixture;
use Tests\TestCase;

class ReportAdminTest extends TestCase
{
    use RefreshDatabase, ReportFixture;

    private const NOVEMBER = ['period' => 'custom', 'from' => '2026-11-01', 'to' => '2026-11-30'];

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

    private function viewer(array $permissions = ['reports.view', 'reports.export']): Admin
    {
        return $this->reportAdmin($permissions);
    }

    /** Parse a streamed CSV response (BOM stripped) into rows. */
    private function csvRows(string $content): array
    {
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $lines = preg_split('/\r?\n/', trim(substr($content, 3)));

        return array_map(fn (string $line) => str_getcsv($line, ',', '"', ''), $lines);
    }

    public function test_every_tab_renders_for_a_viewer(): void
    {
        $admin = $this->viewer();

        foreach (['summary', 'sales', 'products', 'categories', 'payments', 'outstanding', 'delivery', 'status', 'expenses'] as $tab) {
            $this->actingAs($admin, 'admin')
                ->get(route('admin.reports.index', ['tab' => $tab] + self::NOVEMBER))
                ->assertOk()
                ->assertSee('Reports');
        }
    }

    public function test_summary_tab_shows_the_exact_figures_and_definitions(): void
    {
        $this->actingAs($this->viewer(), 'admin')
            ->get(route('admin.reports.index', self::NOVEMBER))
            ->assertOk()
            ->assertSee('৳2,580')   // total sales
            ->assertSee('৳1,080')   // collected
            ->assertSee('৳680')     // outstanding COD
            ->assertSee('৳1,600')   // product revenue
            ->assertSee('৳700')     // gross profit
            ->assertSee('৳260')     // net profit
            ->assertSee('-৳500')    // returns reversal
            ->assertSee('How this is calculated')
            ->assertSee('Gross profit + delivery income − delivery expense − other operating expenses.')
            ->assertSee('apexcharts', false)
            ->assertSee(route('admin.reports.export', ['report' => 'summary'] + self::NOVEMBER));
    }

    public function test_products_and_outstanding_tabs_list_rows(): void
    {
        $admin = $this->viewer();

        $this->actingAs($admin, 'admin')->get(route('admin.reports.index', ['tab' => 'products'] + self::NOVEMBER))
            ->assertOk()->assertSee('Leather Wallet')->assertSee('Cotton Tee')->assertDontSee('Socks');

        $this->actingAs($admin, 'admin')->get(route('admin.reports.index', ['tab' => 'outstanding']))
            ->assertOk()->assertSee($this->orders['B']->order_number)->assertDontSee($this->orders['A']->order_number);
    }

    public function test_presets_resolve_in_the_store_timezone(): void
    {
        $this->at('2026-11-20 23:30:00');

        $this->actingAs($this->viewer(), 'admin')
            ->get(route('admin.reports.index', ['period' => 'month']))
            ->assertOk()
            ->assertSee('01 Nov 2026 – 30 Nov 2026')
            ->assertSee('৳1,600');

        $this->actingAs($this->viewer(), 'admin')
            ->get(route('admin.reports.index', ['period' => 'today']))
            ->assertOk()
            ->assertSee('20 Nov 2026');
    }

    public function test_invalid_period_input_is_rejected(): void
    {
        $admin = $this->viewer();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.index', ['period' => 'custom', 'from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.index', ['period' => 'custom']))
            ->assertSessionHasErrors(['from', 'to']);
        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.index', ['tab' => 'secret']))
            ->assertSessionHasErrors('tab');
        $this->actingAs($admin, 'admin')
            ->get(route('admin.reports.index', ['granularity' => 'hour']))
            ->assertSessionHasErrors('granularity');
    }

    public function test_summary_csv_export_has_bom_headers_and_exact_values(): void
    {
        $response = $this->actingAs($this->viewer(), 'admin')
            ->get(route('admin.reports.export', ['report' => 'summary'] + self::NOVEMBER));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('report-summary-2026-11-01_to_2026-11-30.csv', $response->headers->get('Content-Disposition'));

        $rows = $this->csvRows($response->streamedContent());
        $this->assertSame(['Metric', 'Value', 'How it is calculated'], $rows[0]);

        $values = array_column(array_slice($rows, 1), 1, 0);
        $this->assertSame('2580.00', $values['Total sales (order value)']);
        $this->assertSame('1600.00', $values['Product revenue']);
        $this->assertSame('900.00', $values['Product cost (COGS)']);
        $this->assertSame('260.00', $values['Net operating profit']);
        $this->assertSame('-500.00', $values['Returns reversal: revenue']); // a number, not a guarded text cell
    }

    public function test_every_report_exports_with_the_expected_headers(): void
    {
        $expected = [
            'sales' => ['Period', 'Orders (excl. cancelled)', 'Sales', 'Product revenue', 'Product cost', 'Gross profit'],
            'products' => ['Product', 'SKU', 'Qty sold (net)', 'Revenue', 'Cost', 'Profit', 'Margin %'],
            'categories' => ['Category', 'Qty sold (net)', 'Revenue', 'Cost', 'Profit', 'Margin %'],
            'payments' => ['Section', 'Method / date', 'Payments', 'Amount'],
            'outstanding' => ['Order', 'Delivered at', 'Customer', 'Mobile', 'Payment method', 'Payment status', 'Grand total', 'Paid', 'Outstanding'],
            'delivery' => ['Line', 'Value'],
            'status' => ['Status', 'Orders', 'Value (grand total)'],
            'expenses' => ['Date', 'Category', 'Delivery expense', 'Title', 'Amount', 'Description', 'Recorded by'],
        ];

        $admin = $this->viewer();
        foreach ($expected as $report => $headers) {
            $response = $this->actingAs($admin, 'admin')->get(route('admin.reports.export', ['report' => $report] + self::NOVEMBER));
            $response->assertOk();
            $rows = $this->csvRows($response->streamedContent());
            $this->assertSame($headers, $rows[0], $report);
        }

        // Spot-check content.
        $products = $this->csvRows($this->actingAs($admin, 'admin')->get(route('admin.reports.export', ['report' => 'products'] + self::NOVEMBER))->streamedContent());
        $this->assertSame('Leather Wallet', $products[1][0]);
        $this->assertSame('1000.00', $products[1][3]);

        $outstanding = $this->csvRows($this->actingAs($admin, 'admin')->get(route('admin.reports.export', ['report' => 'outstanding']))->streamedContent());
        $this->assertCount(2, $outstanding);
        $this->assertSame($this->orders['B']->order_number, $outstanding[1][0]);
        $this->assertSame('680.00', $outstanding[1][8]);

        $expenses = $this->csvRows($this->actingAs($admin, 'admin')->get(route('admin.reports.export', ['report' => 'expenses'] + self::NOVEMBER))->streamedContent());
        $this->assertCount(3, $expenses);
        $this->assertSame(['Courier', 'Yes', '100.00'], [$expenses[1][1], $expenses[1][2], $expenses[1][4]]);
    }

    public function test_csv_cells_are_guarded_against_formulas(): void
    {
        $this->assertSame("'=HYPERLINK(\"x\")", CsvExporter::cell('=HYPERLINK("x")'));
        $this->assertSame("'+880", CsvExporter::cell('+880'));
        $this->assertSame("'@SUM(A1)", CsvExporter::cell('@SUM(A1)'));
        $this->assertSame("'-cmd", CsvExporter::cell('-cmd'));
        $this->assertSame('-500.00', CsvExporter::cell('-500.00'));
        $this->assertSame('12', CsvExporter::cell(12));
        $this->assertSame('Yes', CsvExporter::cell(true));
        $this->assertSame('', CsvExporter::cell(null));
        $this->assertSame('৳ টাকা', CsvExporter::cell('৳ টাকা'));
    }

    public function test_permissions_are_enforced(): void
    {
        $this->get(route('admin.reports.index'))->assertRedirect(route('adminLogin'));
        $this->get(route('admin.reports.export', 'summary'))->assertRedirect(route('adminLogin'));

        $this->actingAs($this->reportAdmin(), 'admin')->get(route('admin.reports.index'))->assertForbidden();

        $viewOnly = $this->viewer(['reports.view']);
        $this->actingAs($viewOnly, 'admin')->get(route('admin.reports.index', self::NOVEMBER))
            ->assertOk()
            ->assertDontSee('Export CSV');
        $this->actingAs($viewOnly, 'admin')->get(route('admin.reports.export', ['report' => 'summary'] + self::NOVEMBER))->assertForbidden();

        $exportOnly = $this->viewer(['reports.export']);
        $this->actingAs($exportOnly, 'admin')->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($exportOnly, 'admin')->get(route('admin.reports.export', ['report' => 'summary'] + self::NOVEMBER))->assertOk();

        $this->actingAs($this->viewer(), 'admin')->get('/admin/reports/export/unknown')->assertNotFound();
    }

    public function test_super_admin_sees_reports(): void
    {
        $super = Admin::factory()->create();
        $super->assignRole('SuperAdmin');

        $this->actingAs($super, 'admin')->get(route('admin.reports.index', self::NOVEMBER))->assertOk()->assertSee('Export CSV');
    }
}
