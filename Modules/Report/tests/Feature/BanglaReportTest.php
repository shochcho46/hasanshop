<?php

namespace Modules\Report\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Services\ReportService;
use Modules\Report\Support\DateBucket;
use Modules\Report\Support\DateRange;
use Modules\Report\Tests\Support\ReportFixture;
use Tests\Feature\I18n\I18nTestCase;

/** The reports and expenses pages, CSV exports and labels in Bangla (?lang=bn). */
class BanglaReportTest extends I18nTestCase
{
    use ReportFixture;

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

    private function viewer(): Admin
    {
        return $this->reportAdmin(['reports.view', 'reports.export', 'expenses.view', 'expenses.create', 'expenses.edit', 'expenses.delete']);
    }

    /** @return list<list<string>> */
    private function csvRows(string $content): array
    {
        $lines = preg_split('/\r?\n/', trim(substr($content, 3)));

        return array_map(fn (string $line) => str_getcsv($line, ',', '"', ''), $lines);
    }

    public function test_summary_tab_is_in_bangla_with_bangla_digits(): void
    {
        $this->actingAs($this->viewer(), 'admin')
            ->get(route('admin.reports.index', self::NOVEMBER + ['lang' => 'bn']))
            ->assertOk()
            ->assertSee('রিপোর্ট')
            ->assertSee('লাভ-ক্ষতির বিবরণী')
            ->assertSee('মোট বিক্রি (অর্ডার মূল্য)')
            ->assertSee('কীভাবে হিসাব করা হয়')
            ->assertSee(__('report::reports.definitions.net_profit', [], 'bn'))
            ->assertSee('০১ নভেম্বর ২০২৬ – ৩০ নভেম্বর ২০২৬')
            ->assertSee('৳২,৫৮০')   // total sales
            ->assertSee('৳১,০৮০')   // collected
            ->assertSee('-৳৫০০')    // returns reversal
            ->assertDontSee('৳2,580')
            ->assertDontSee('How this is calculated')
            ->assertDontSee('Profit and loss statement')
            ->assertDontSee('Export CSV');
    }

    public function test_every_tab_renders_in_bangla(): void
    {
        $admin = $this->viewer();
        $headings = [
            'summary' => 'স্ট্যাটাস অনুযায়ী অর্ডার',
            'sales' => 'সময়কাল',
            'products' => 'Leather Wallet',
            'categories' => 'ক্যাটাগরি',
            'payments' => 'পদ্ধতি অনুযায়ী',
            'outstanding' => 'মোট বকেয়া',
            'delivery' => 'ডেলিভারি খরচের ক্যাটাগরি',
            'status' => 'মূল্য (সর্বমোট)',
            'expenses' => 'খরচ পেজ খুলুন',
        ];

        foreach ($headings as $tab => $text) {
            $this->actingAs($admin, 'admin')
                ->withSession(['locale' => 'bn'])
                ->get(route('admin.reports.index', ['tab' => $tab] + self::NOVEMBER))
                ->assertOk()
                ->assertSee($text)
                ->assertSee('CSV ডাউনলোড')
                ->assertDontSee('Group by')
                ->assertDontSee('Apply</button>', false);
        }
    }

    public function test_sales_series_and_status_labels_use_bangla(): void
    {
        $this->actingAs($this->viewer(), 'admin')
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.reports.index', ['tab' => 'sales', 'granularity' => 'week'] + self::NOVEMBER))
            ->assertOk()
            ->assertSee('সাপ্তাহিক')
            ->assertSee('০৯ নভেম্বর থেকে সপ্তাহ')
            ->assertDontSee('Week of');

        $this->actingAs($this->viewer(), 'admin')
            ->withSession(['locale' => 'bn'])
            ->get(route('admin.reports.index', ['tab' => 'status'] + self::NOVEMBER))
            ->assertOk()
            ->assertSee('ডেলিভারি হয়েছে')
            ->assertDontSee('>Delivered<', false);
    }

    public function test_csv_headers_are_bangla_but_values_stay_machine_readable(): void
    {
        $admin = $this->viewer();

        $summary = $this->csvRows($this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->get(route('admin.reports.export', ['report' => 'summary'] + self::NOVEMBER))
            ->assertOk()->streamedContent());

        $this->assertSame(['হিসাব', 'মান', 'কীভাবে হিসাব করা হয়'], $summary[0]);
        $this->assertSame(['মোট বিক্রি (অর্ডার মূল্য)', '2580.00'], array_slice($summary[2], 0, 2));
        $this->assertSame('2026-11-01 থেকে 2026-11-30', $summary[1][1]);

        $sales = $this->csvRows($this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->get(route('admin.reports.export', ['report' => 'sales', 'granularity' => 'day'] + self::NOVEMBER))
            ->assertOk()->streamedContent());

        $this->assertSame('সময়কাল', $sales[0][0]);
        $this->assertSame('01 Nov', $sales[1][0]); // period labels and numbers keep English digits

        $expenses = $this->csvRows($this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->get(route('admin.reports.export', ['report' => 'expenses'] + self::NOVEMBER))
            ->assertOk()->streamedContent());

        $this->assertSame(['তারিখ', 'ক্যাটাগরি', 'ডেলিভারি খরচ', 'শিরোনাম', 'পরিমাণ', 'বিবরণ', 'যিনি লিখেছেন'], $expenses[0]);
        $this->assertContains('হ্যাঁ', array_column(array_slice($expenses, 1), 2));
        $this->assertContains('2026-11-15', array_column(array_slice($expenses, 1), 0));
    }

    public function test_english_stays_the_default(): void
    {
        $this->actingAs($this->viewer(), 'admin')
            ->get(route('admin.reports.index', self::NOVEMBER))
            ->assertOk()
            ->assertSee('Profit and loss statement')
            ->assertSee('01 Nov 2026 – 30 Nov 2026')
            ->assertSee('৳2,580')
            ->assertDontSee('রিপোর্ট');
    }

    public function test_dashboard_cache_is_kept_per_language(): void
    {
        $service = app(ReportService::class);
        $range = DateRange::month(2026, 11);

        app()->setLocale('en');
        $english = $service->dashboard($range);
        app()->setLocale('bn');
        $bangla = $service->dashboard($range);
        app()->setLocale('en');

        $this->assertSame('01 Nov 2026 – 30 Nov 2026', $english['range']['label']);
        $this->assertSame('০১ নভেম্বর ২০২৬ – ৩০ নভেম্বর ২০২৬', $bangla['range']['label']);
    }

    public function test_bucket_labels(): void
    {
        $this->assertSame('Week of 02 Nov', DateBucket::label('2026-11-02', 'week'));

        app()->setLocale('bn');
        $this->assertSame('০২ নভেম্বর থেকে সপ্তাহ', DateBucket::label('2026-11-02', 'week'));
        $this->assertSame('নভেম্বর ২০২৬', DateBucket::label('2026-11', 'month'));
        $this->assertSame('২০২৬', DateBucket::label('2026', 'year'));
        $this->assertSame('Week of 02 Nov', DateBucket::label('2026-11-02', 'week', 'en'));
        app()->setLocale('en');
    }

    public function test_expenses_pages_flash_and_validation_in_bangla(): void
    {
        Storage::fake('local');
        $admin = $this->viewer();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.expenses.index', ['lang' => 'bn', 'from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('খরচ')
            ->assertSee('নতুন খরচ')
            ->assertSee('খরচের ক্যাটাগরি')
            ->assertSee('এই তালিকার মোট (২ টি খরচ)')
            ->assertSee('৳৫০০')
            ->assertSee('১৫ নভেম্বর ২০২৬')
            ->assertDontSee('New expense')
            ->assertDontSee('Recorded by');

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->get(route('admin.expenses.create'))
            ->assertOk()
            ->assertSee('খরচ সেভ করুন')
            ->assertSee('রসিদ / সংযুক্তি')
            ->assertDontSee('Save expense');

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->from(route('admin.expenses.create'))
            ->post(route('admin.expenses.store'), [
                'expense_category_id' => ExpenseCategory::bySlug('packaging')->id,
                'title' => 'Poly mailers',
                'amount' => '0',
                'expense_date' => '2026-11-20',
            ])
            ->assertSessionHasErrors(['amount' => 'পরিমাণ শূন্যের বেশি হতে হবে।']);

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.expenses.store'), [
                'expense_category_id' => ExpenseCategory::bySlug('packaging')->id,
                'title' => 'Poly mailers',
                'amount' => '1250.50',
                'expense_date' => '2026-11-20',
            ])
            ->assertRedirect(route('admin.expenses.index'))
            ->assertSessionHas('message', '"Poly mailers" খরচ (৳১,২৫০.৫০) সেভ হয়েছে।');
    }

    public function test_category_in_use_message_in_bangla(): void
    {
        $courier = ExpenseCategory::bySlug('courier');

        $this->actingAs($this->viewer(), 'admin')->withSession(['locale' => 'bn'])
            ->from(route('admin.expenses.index'))
            ->delete(route('admin.expenses.categories.destroy', $courier))
            ->assertSessionHas('message', '"কুরিয়ার" ক্যাটাগরিতে ১ টি খরচ আছে, তাই মোছা যাবে না। বরং নাম বদলান বা নিষ্ক্রিয় করুন।');
    }
}
