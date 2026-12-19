<?php

namespace Modules\Admin\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Admin\Services\DashboardService;
use Modules\Courier\Models\CourierShipment;
use Modules\Product\Models\Product;
use Modules\Report\Services\ReportService;
use Modules\Report\Support\DateRange;
use Modules\Report\Tests\Support\ReportFixture;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase, ReportFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function admin(array $permissions): Admin
    {
        $admin = Admin::factory()->create(['name' => 'Nadia Rahman']);
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::factory()->create(['name' => 'Owner Admin']);
        $admin->assignRole('SuperAdmin');

        return $admin;
    }

    public function test_dashboard_needs_the_dashboard_view_permission(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('adminLogin'));

        $this->actingAs($this->admin(['orders.view']), 'admin')
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($this->admin(['dashboard.view']), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total sales')
            ->assertSee('Net profit');
    }

    public function test_fresh_install_shows_empty_states_and_no_demo_leftovers(): void
    {
        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('No sales activity in this period yet')
            ->assertSee('All caught up')
            ->assertSee('No orders yet')
            ->assertSee('৳0')
            ->assertDontSee('AdminLTE')
            ->assertDontSee('Brad Diesel')
            ->assertDontSee('dist/assets/img', false)
            ->assertDontSee('Documentations');
    }

    public function test_card_values_equal_report_service_dashboard_figures(): void
    {
        $this->buildFixture();
        $this->at('2026-11-25 10:00:00');

        $expected = app(ReportService::class)->dashboard(DateRange::thisMonth());
        $this->assertSame('2580.00', $expected['cards']['total_sales']);

        $response = $this->actingAs($this->admin(['dashboard.view']), 'admin')
            ->get(route('admin.dashboard', ['period' => 'month']))
            ->assertOk()
            ->assertViewHas('report', fn (array $report) => $report['cards'] === $expected['cards'] && $report['orders'] === $expected['orders']);

        foreach (['total_sales', 'collected', 'outstanding_cod', 'gross_profit', 'net_profit', 'product_cost', 'delivery_income', 'total_discounts'] as $key) {
            $response->assertSee(money($expected['cards'][$key]));
        }

        $response->assertSee('৳2,580')   // total sales
            ->assertSee('৳1,080')        // collected
            ->assertSee('৳680')          // outstanding COD
            ->assertSee('৳700')          // gross profit
            ->assertSee('৳260')          // net profit
            ->assertSee(ReportService::DEFINITIONS['net_profit'])
            ->assertSee('data-apex-chart', false);

        // Order cards: 5 placed in November, one each pending/cancelled/returned, two delivered.
        $orders = $response->viewData('orderCards');
        $this->assertSame(5, collect($orders)->firstWhere('key', 'total')['raw']);
        $this->assertSame(1, collect($orders)->firstWhere('key', 'pending')['raw']);
        $this->assertSame(2, collect($orders)->firstWhere('key', 'delivered')['raw']);
        $this->assertSame(1, collect($orders)->firstWhere('key', 'cancelled')['raw']);
    }

    public function test_period_switcher_uses_the_matching_range_and_rejects_unknown_values(): void
    {
        $this->buildFixture();
        $this->at('2026-11-25 10:00:00');
        $admin = $this->admin(['dashboard.view']);

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['period' => 'today']))
            ->assertOk()
            ->assertViewHas('period', 'today')
            ->assertViewHas('report', fn (array $r) => $r['range']['from'] === '2026-11-25' && $r['cards']['total_sales'] === '0.00');

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['period' => '7d']))
            ->assertViewHas('report', fn (array $r) => $r['range']['from'] === '2026-11-19' && $r['range']['to'] === '2026-11-25');

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['period' => 'year']))
            ->assertViewHas('report', fn (array $r) => $r['cards']['total_sales'] === '2580.00');

        $this->actingAs($admin, 'admin')->get(route('admin.dashboard', ['period' => 'nonsense']))
            ->assertOk()
            ->assertViewHas('period', DashboardService::DEFAULT_PERIOD);

        $this->actingAs($admin, 'admin')->get('/admin/dashboard?period[]=x')->assertOk()->assertViewHas('period', 'month');
    }

    public function test_needs_attention_lists_pending_low_stock_failed_courier_and_old_cod(): void
    {
        $this->buildFixture();
        $this->at('2026-11-25 10:00:00');

        $lowStock = Product::factory()->stock(2)->create(['name' => 'Almost Gone Mug']);
        $shipment = CourierShipment::factory()->forOrder($this->orders['A'])->create(['last_error' => 'Steadfast said: invalid phone']);

        $response = $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Needs attention');

        // Pending order E with a quick-confirm link.
        $response->assertSee($this->orders['E']->order_number)
            ->assertSee(route('admin.orders.show', ['order' => $this->orders['E'], 'action' => 'confirm']), false);

        // Low stock product.
        $response->assertSee('Almost Gone Mug')->assertSee('2 left');

        // Failed courier booking.
        $response->assertSee('Steadfast said: invalid phone')->assertSee(route('admin.courier.show', $shipment), false);

        // COD order B delivered on 11-12 and still unpaid (> 7 days); A is paid, D returned.
        $stale = $response->viewData('attention')['staleCod'];
        $this->assertSame(1, $stale['count']);
        $this->assertSame('680.00', $stale['total']);
        $this->assertSame($this->orders['B']->id, $stale['items']->first()->id);

        // Recent orders table.
        $response->assertSee('Latest orders')->assertSee($this->orders['A']->order_number);
    }

    public function test_attention_widgets_follow_permissions(): void
    {
        $this->buildFixture();
        $this->at('2026-11-25 10:00:00');

        $response = $this->actingAs($this->admin(['dashboard.view']), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Latest orders')
            ->assertDontSee('Failed courier bookings');

        $attention = $response->viewData('attention');
        $this->assertNull($attention['pending']);
        $this->assertNull($attention['lowStock']);
        $this->assertNull($attention['failedShipments']);
        $this->assertNull($response->viewData('recentOrders'));
    }

    public function test_sidebar_items_follow_permissions(): void
    {
        $this->buildFixture();
        $this->at('2026-11-25 10:00:00');

        // Only orders.view: Orders (with the pending badge) but not Reports, Products or Settings.
        $response = $this->actingAs($this->admin(['orders.view']), 'admin')
            ->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('href="'.route('admin.orders.index').'" class="nav-link active"', false)
            ->assertSee('data-pending-orders="1"', false)
            ->assertDontSee(route('admin.reports.index'))
            ->assertDontSee(route('admin.products.index'))
            ->assertDontSee('href="'.route('admin.dashboard').'" class="nav-link', false)
            ->assertDontSee(route('admin.roleIndex'));

        // SuperAdmin sees all twelve sections, the settings sub-menu and the admins page.
        $response = $this->actingAs($this->superAdmin(), 'admin')->get(route('admin.dashboard'))->assertOk();
        foreach (['admin.dashboard', 'admin.products.index', 'admin.categories.index', 'admin.inventory.index', 'admin.orders.index',
            'admin.customers.index', 'admin.courier.index', 'admin.payments.index', 'admin.expenses.index', 'admin.reports.index',
            'admin.roleIndex', 'admin.permissionIndex', 'admin.admins.index'] as $name) {
            $response->assertSee('href="'.route($name).'"', false);
        }
        foreach (['general', 'checkout', 'delivery', 'payment', 'courier', 'inventory', 'notification'] as $group) {
            $response->assertSee('href="'.route('admin.settings.edit', $group).'"', false);
        }
        $response->assertSee('Users &amp; Permissions', false)->assertSee('class="nav-link active"', false);
    }

    public function test_header_shows_store_name_from_settings(): void
    {
        $this->setting('general', 'store_name', 'Bazaar Bangla');

        $this->actingAs($this->superAdmin(), 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Bazaar Bangla')
            ->assertSee('css/admin-theme.css', false);
    }
}
