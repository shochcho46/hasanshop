<?php

namespace Modules\Report\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Report\Database\Seeders\ExpenseCategorySeeder;
use Modules\Report\Models\Expense;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Services\ReportService;
use Tests\TestCase;

class ExpenseAdminTest extends TestCase
{
    use RefreshDatabase;

    private const ALL = ['expenses.view', 'expenses.create', 'expenses.edit', 'expenses.delete'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        Storage::fake('local');
    }

    private function admin(array $permissions = self::ALL): Admin
    {
        $admin = Admin::factory()->create();
        if ($permissions !== []) {
            $admin->givePermissionTo($permissions);
        }

        return $admin;
    }

    private function category(string $slug): ExpenseCategory
    {
        return ExpenseCategory::bySlug($slug);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'expense_category_id' => $this->category('packaging')->id,
            'title' => 'Poly mailers (500 pcs)',
            'amount' => '1,250.50',
            'expense_date' => now()->toDateString(),
            'description' => 'Bought from Chawkbazar',
        ];
    }

    public function test_default_categories_are_seeded_with_courier_as_delivery_expense(): void
    {
        $categories = ExpenseCategory::query()->orderBy('id')->get();

        $this->assertSame(['Packaging', 'Marketing', 'Office', 'Courier', 'Other'], $categories->pluck('name')->all());
        $this->assertSame(['courier'], $categories->where('is_delivery_expense', true)->pluck('slug')->values()->all());

        // The seeder is idempotent and never overwrites an owner's rename.
        $this->category('office')->update(['name' => 'Office rent']);
        $this->seed(ExpenseCategorySeeder::class);
        $this->assertSame(5, ExpenseCategory::count());
        $this->assertSame('Office rent', $this->category('office')->name);
    }

    public function test_admin_creates_an_expense_with_an_attachment(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.expenses.store'), $this->payload([
                'attachment' => UploadedFile::fake()->createWithContent('receipt.pdf', "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n"),
            ]))
            ->assertRedirect(route('admin.expenses.index'))
            ->assertSessionHas('alert-type', 'success');

        $expense = Expense::query()->sole();
        $this->assertSame('1250.50', (string) $expense->amount);
        $this->assertSame('Poly mailers (500 pcs)', $expense->title);
        $this->assertSame($admin->id, $expense->created_by_admin_id);
        $this->assertSame(now()->toDateString(), $expense->expense_date->toDateString());

        $media = $expense->attachment();
        $this->assertNotNull($media);
        $this->assertSame('local', $media->disk);
        Storage::disk('local')->assertExists($media->getPathRelativeToRoot());

        // Only admins with expenses.view can open the private receipt.
        $this->actingAs($admin, 'admin')->get(route('admin.expenses.attachment', $expense))->assertOk();
        $this->actingAs($this->admin([]), 'admin')->get(route('admin.expenses.attachment', $expense))->assertForbidden();
    }

    public function test_validation_rules(): void
    {
        $admin = $this->admin();
        $office = $this->category('office');
        $office->update(['is_active' => false]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.expenses.store'), [
                'expense_category_id' => $office->id,
                'title' => '',
                'amount' => '0',
                'expense_date' => now()->addDay()->toDateString(),
                'attachment' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
            ])
            ->assertSessionHasErrors(['expense_category_id', 'title', 'amount', 'expense_date', 'attachment']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.expenses.store'), $this->payload(['amount' => '12.345']))
            ->assertSessionHasErrors('amount');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.expenses.store'), $this->payload([
                'attachment' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('attachment');

        $this->assertSame(0, Expense::count());
    }

    public function test_update_replaces_and_removes_the_attachment(): void
    {
        $admin = $this->admin();
        $expense = Expense::factory()->create(['expense_category_id' => $this->category('marketing')->id, 'amount' => '500.00']);
        $expense->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection('attachment');

        $this->actingAs($admin, 'admin')->get(route('admin.expenses.edit', $expense))->assertOk()->assertSee('old.jpg');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.expenses.update', $expense), $this->payload([
                'expense_category_id' => $this->category('marketing')->id,
                'title' => 'Facebook ads',
                'amount' => '750',
                'attachment' => UploadedFile::fake()->image('new.png'),
            ]))
            ->assertRedirect(route('admin.expenses.index'));

        $expense->refresh();
        $this->assertSame('750.00', (string) $expense->amount);
        $this->assertSame('Facebook ads', $expense->title);
        $this->assertCount(1, $expense->getMedia('attachment'));
        $this->assertSame('new.png', $expense->attachment()->file_name);

        $this->actingAs($admin, 'admin')
            ->put(route('admin.expenses.update', $expense), $this->payload(['remove_attachment' => '1']))
            ->assertRedirect();
        $this->assertNull($expense->fresh()->attachment());
    }

    public function test_delete_is_soft_and_flushes_the_report_cache(): void
    {
        $admin = $this->admin();
        $expense = Expense::factory()->create(['expense_category_id' => $this->category('office')->id]);
        $before = (int) cache()->get(ReportService::CACHE_VERSION_KEY, 1);

        $this->actingAs($admin, 'admin')->delete(route('admin.expenses.destroy', $expense))->assertRedirect();

        $this->assertSoftDeleted($expense);
        $this->assertGreaterThan($before, (int) cache()->get(ReportService::CACHE_VERSION_KEY, 1));
    }

    public function test_index_filters_and_shows_the_period_total(): void
    {
        $admin = $this->admin();
        Expense::factory()->create(['expense_category_id' => $this->category('courier')->id, 'title' => 'Steadfast invoice', 'amount' => '100.00', 'expense_date' => '2026-11-05']);
        Expense::factory()->create(['expense_category_id' => $this->category('marketing')->id, 'title' => 'Boost post', 'amount' => '500.00', 'expense_date' => '2026-11-15']);
        Expense::factory()->create(['expense_category_id' => $this->category('marketing')->id, 'title' => 'Leaflets', 'amount' => '250.25', 'expense_date' => '2026-10-31']);

        $this->actingAs($admin, 'admin')->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertSee('Steadfast invoice')->assertSee('Leaflets')
            ->assertSee('৳850.25');

        $this->actingAs($admin, 'admin')->get(route('admin.expenses.index', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertSee('Boost post')->assertDontSee('Leaflets')
            ->assertSee('৳600');

        $this->actingAs($admin, 'admin')->get(route('admin.expenses.index', ['category' => $this->category('marketing')->id, 'q' => 'boost']))
            ->assertOk()
            ->assertSee('Boost post')->assertDontSee('Steadfast invoice')->assertDontSee('Leaflets');

        $this->actingAs($admin, 'admin')->get(route('admin.expenses.index', ['from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_category_add_rename_and_delete_rules(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.expenses.index'))
            ->post(route('admin.expenses.categories.store'), ['name' => 'Pathao', 'is_delivery_expense' => '1', 'is_active' => '1'])
            ->assertRedirect(route('admin.expenses.index'));
        $pathao = ExpenseCategory::query()->where('name', 'Pathao')->sole();
        $this->assertTrue($pathao->is_delivery_expense);
        $this->assertSame('pathao', $pathao->slug);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.expenses.categories.store'), ['name' => 'Courier'])
            ->assertSessionHasErrors(['name'], null, 'expenseCategory');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.expenses.categories.update', $pathao), ['name' => 'Pathao Courier', 'is_delivery_expense' => '1', 'is_active' => '0'])
            ->assertRedirect();
        $pathao->refresh();
        $this->assertSame('Pathao Courier', $pathao->name);
        $this->assertFalse($pathao->is_active);
        $this->assertSame('pathao', $pathao->slug);

        // In use (even by a deleted expense) → cannot be deleted.
        $used = Expense::factory()->create(['expense_category_id' => $this->category('office')->id]);
        $used->delete();
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.expenses.categories.destroy', $this->category('office')))
            ->assertRedirect()
            ->assertSessionHas('alert-type', 'error');
        $this->assertNotNull($this->category('office'));

        // Unused → deleted.
        $this->actingAs($admin, 'admin')->delete(route('admin.expenses.categories.destroy', $pathao))->assertRedirect();
        $this->assertModelMissing($pathao);
    }

    public function test_permissions_are_enforced(): void
    {
        $expense = Expense::factory()->create(['expense_category_id' => $this->category('office')->id]);

        $this->get(route('admin.expenses.index'))->assertRedirect(route('adminLogin'));

        $none = $this->admin([]);
        $this->actingAs($none, 'admin')->get(route('admin.expenses.index'))->assertForbidden();

        $viewer = $this->admin(['expenses.view']);
        $this->actingAs($viewer, 'admin')->get(route('admin.expenses.index'))
            ->assertOk()
            ->assertDontSee(route('admin.expenses.create'))
            ->assertDontSee(route('admin.expenses.edit', $expense));
        $this->actingAs($viewer, 'admin')->get(route('admin.expenses.create'))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.expenses.store'), $this->payload())->assertForbidden();
        $this->actingAs($viewer, 'admin')->put(route('admin.expenses.update', $expense), $this->payload())->assertForbidden();
        $this->actingAs($viewer, 'admin')->delete(route('admin.expenses.destroy', $expense))->assertForbidden();
        $this->actingAs($viewer, 'admin')->post(route('admin.expenses.categories.store'), ['name' => 'X'])->assertForbidden();
        $this->actingAs($viewer, 'admin')->delete(route('admin.expenses.categories.destroy', $this->category('other')))->assertForbidden();

        $this->assertNotSoftDeleted($expense);
        $this->assertSame(1, Expense::count());

        $creator = $this->admin(['expenses.view', 'expenses.create']);
        $this->actingAs($creator, 'admin')->get(route('admin.expenses.index'))->assertSee(route('admin.expenses.create'));
        $this->actingAs($creator, 'admin')->get(route('admin.expenses.create'))->assertOk()->assertSee('Packaging');
    }

    public function test_sidebar_shows_expenses_and_reports_only_with_permission(): void
    {
        $this->actingAs($this->admin(['expenses.view', 'reports.view']), 'admin')
            ->get(route('admin.expenses.index'))
            ->assertSee(route('admin.reports.index'))
            ->assertSee('>Expenses<', false);

        $this->actingAs($this->admin(['expenses.view']), 'admin')
            ->get(route('admin.expenses.index'))
            ->assertDontSee(route('admin.reports.index'));
    }
}
