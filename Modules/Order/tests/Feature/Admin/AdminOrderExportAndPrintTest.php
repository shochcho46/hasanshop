<?php

namespace Modules\Order\Tests\Feature\Admin;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Tests\TestCase;

/** Phase 08: CSV export and the printable invoice / packing slip. */
class AdminOrderExportAndPrintTest extends TestCase
{
    use OrderTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function admin(array $permissions = ['orders.view', 'orders.export']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    /** @return list<list<string>> */
    private function csvRows(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = array_values(array_filter(preg_split('/\r?\n/', trim($content))));

        return array_map(fn (string $line) => str_getcsv($line), $lines);
    }

    public function test_csv_export_streams_text_csv_with_a_header_row(): void
    {
        $product = $this->product('1000.00', '800.00', 20);
        $a = $this->placeOrder([[$product, 1]], ['name' => 'Alpha Buyer']);
        $b = $this->placeOrder([[$product, 2]], ['name' => 'Bravo Buyer']);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.orders.export'));

        $response->assertOk();
        $this->assertStringStartsWith('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=orders-', $response->headers->get('Content-Disposition'));

        $rows = $this->csvRows($response->streamedContent());
        $this->assertSame('Order number', $rows[0][0]);
        $this->assertContains('Grand total', $rows[0]);
        $this->assertCount(3, $rows);

        $byNumber = collect(array_slice($rows, 1))->keyBy(0);
        $this->assertSame('Alpha Buyer', $byNumber[$a->order_number][2]);
        $grandTotalColumn = array_search('Grand total', $rows[0], true);
        $this->assertSame('880.00', $byNumber[$a->order_number][$grandTotalColumn]);
        $this->assertSame('1680.00', $byNumber[$b->order_number][$grandTotalColumn]);
    }

    public function test_csv_export_respects_filters_and_the_bulk_selection(): void
    {
        $product = $this->product(stock: 20);
        $a = $this->placeOrder([[$product, 1]]);
        $b = $this->placeOrder([[$product, 1]]);
        $c = $this->placeOrder([[$product, 1]]);
        app(OrderStateMachine::class)->transition($c, OrderStatus::Confirmed, Actor::system());

        $admin = $this->admin();

        $selected = $this->csvRows($this->actingAs($admin, 'admin')->get(route('admin.orders.export', ['ids' => [$a->id, $c->id]]))->streamedContent());
        $this->assertEqualsCanonicalizing([$a->order_number, $c->order_number], array_column(array_slice($selected, 1), 0));

        $confirmed = $this->csvRows($this->actingAs($admin, 'admin')->get(route('admin.orders.export', ['status' => 'confirmed']))->streamedContent());
        $this->assertSame([$c->order_number], array_column(array_slice($confirmed, 1), 0));
        $this->assertNotContains($b->order_number, array_column(array_slice($confirmed, 1), 0));
    }

    public function test_csv_export_neutralises_formula_cells(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]], ['name' => '=HYPERLINK("http://evil")']);

        $rows = $this->csvRows($this->actingAs($this->admin(), 'admin')->get(route('admin.orders.export'))->streamedContent());

        $this->assertSame($order->order_number, $rows[1][0]);
        $this->assertSame('\'=HYPERLINK("http://evil")', $rows[1][2]);
    }

    public function test_csv_export_needs_orders_export(): void
    {
        $this->actingAs($this->admin(['orders.view']), 'admin')->get(route('admin.orders.export'))->assertForbidden();
    }

    public function test_invoice_returns_200_with_prices_and_tracking_link(): void
    {
        $this->setting('general', 'store_name', 'Hasan Shop BD');
        $order = $this->placeOrder([[$this->product('1000.00', '800.00'), 2]]);

        $this->actingAs($this->admin(['orders.view']), 'admin')->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee('Invoice')
            ->assertSee('Hasan Shop BD')
            ->assertSee($order->order_number)
            ->assertSee(money('800.00'))
            ->assertSee(money($order->grand_total))
            ->assertSee($order->payment_status->label())
            ->assertSee($order->trackingUrl())
            ->assertSee('@media print', false)
            ->assertSee('window.print()', false)
            ->assertDontSee('app-sidebar', false); // no admin chrome
    }

    public function test_packing_slip_returns_200_without_prices(): void
    {
        $order = $this->placeOrder([[$this->product('1000.00', '800.00'), 3]]);
        /** @var Order $order */
        $order->refresh();

        $response = $this->actingAs($this->admin(['orders.view']), 'admin')->get(route('admin.orders.packing-slip', $order))
            ->assertOk()
            ->assertSee('Packing slip')
            ->assertSee($order->order_number)
            ->assertSee($order->customer_address)
            ->assertSee($order->items->first()->product_name)
            ->assertSee('@media print', false);

        $html = $response->getContent();
        $this->assertStringNotContainsString('৳', $html);
        preg_match('#<main[^>]*>(.*)</main>#s', $html, $sheet);
        $this->assertNotEmpty($sheet);
        $this->assertStringNotContainsString('800', strip_tags($sheet[1])); // no unit price anywhere on the slip
        $this->assertStringNotContainsString('Grand total', $html);
        $this->assertStringNotContainsString('Unit price', $html);
    }

    public function test_print_views_need_orders_view(): void
    {
        $order = $this->placeOrder([[$this->product(), 1]]);

        $this->actingAs($this->admin(['products.view']), 'admin')->get(route('admin.orders.invoice', $order))->assertForbidden();
        $this->actingAs($this->admin(['products.view']), 'admin')->get(route('admin.orders.packing-slip', $order))->assertForbidden();
    }
}
