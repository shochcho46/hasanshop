<?php

namespace Tests\Feature\Acceptance;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Category\Models\Category;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Models\CourierShipment;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Modules\Product\Models\Product;
use Modules\Report\Models\ExpenseCategory;
use Modules\Report\Services\ReportService;
use Modules\Report\Support\DateRange;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

/**
 * Phase 13 final acceptance: the owner's six "few clicks" goals (SPEC header), end to end through
 * the real HTTP endpoints, with the Steadfast API faked (never a real call).
 *
 * Guest browses → adds to cart → checks out (name, mobile, address only) → admin sees the order →
 * confirms with a new delivery fee → sends it to Steadfast (marks shipped) → the courier webhook
 * reports delivered → admin records the cash → expenses → the report shows the exact profit.
 */
class OwnerJourneyTest extends TestCase
{
    use RefreshDatabase;

    private const STEADFAST = 'https://portal.packzy.com/api/v1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);

        $settings = app(SettingService::class);
        $settings->set('delivery', 'default_fee', '80.00');
        $settings->set('courier', 'steadfast_enabled', true);
        $settings->set('courier', 'steadfast_api_key', 'qa-api-key-0123456789');
        $settings->set('courier', 'steadfast_secret_key', 'qa-secret-key-0123456789');
        $settings->set('courier', 'webhook_token', 'qa-webhook-token-0123456789');
    }

    private function owner(): Admin
    {
        $admin = Admin::factory()->create();
        $admin->assignRole('SuperAdmin');

        return $admin;
    }

    public function test_the_owner_runs_the_whole_shop_in_a_few_clicks(): void
    {
        $owner = $this->owner();

        // 1. The owner adds a product in seconds (only the simple form fields).
        $category = Category::factory()->create(['name' => 'Panjabi', 'is_active' => true]);
        $this->actingAs($owner, 'admin')->post(route('admin.products.store'), [
            'name' => 'Eid Cotton Panjabi',
            'category_id' => $category->id,
            'regular_price' => '1000',
            'selling_price' => '800',
            'cost_price' => '500',
            'stock_quantity' => '5',
            'track_stock' => '1',
            'is_active' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $product = Product::where('name', 'Eid Cotton Panjabi')->sole();
        $this->assertSame('800.00', (string) $product->selling_price);
        auth('admin')->logout();

        // 2. A guest browses, sees the backend-computed discount, and adds two to the cart.
        $this->get(route('shop.index'))->assertOk()->assertSee('Eid Cotton Panjabi');
        $this->get(route('shop.product', $product->slug))->assertOk()->assertSee('20%');
        $this->postJson(route('shop.cart.items.store'), ['product_id' => $product->id, 'quantity' => 2])->assertOk();

        // 3. The guest checks out with name, mobile and address only (no email, no account).
        $key = (string) Str::uuid();
        $payload = [
            'name' => 'Karim Ahmed',
            'phone' => '01812345678',
            'address' => 'House 7, Road 3, Mirpur',
            'payment_method' => 'cod',
            'idempotency_key' => $key,
            'subtotal' => '1', // client prices are ignored
        ];
        $this->post(route('shop.checkout.store'), $payload)->assertRedirect();
        $this->post(route('shop.checkout.store'), $payload)->assertRedirect(); // double submit

        $order = Order::sole();
        $this->assertNull($order->customer_id);
        $this->assertSame('2000.00', (string) $order->subtotal); // at regular prices
        $this->assertSame('400.00', (string) $order->discount_total);
        $this->assertSame('1600.00', (string) $order->items_total);
        $this->assertSame('80.00', (string) $order->delivery_fee);
        $this->assertSame('1680.00', (string) $order->grand_total);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(3, $product->fresh()->stock_quantity);
        $this->get(route('shop.track', $order->tracking_token))->assertOk()->assertSee($order->order_number);

        // 4. The owner sees the order and confirms it with a new delivery fee.
        $this->actingAs($owner, 'admin')->get(route('admin.orders.index'))->assertOk()->assertSee($order->order_number);
        $this->actingAs($owner, 'admin')->post(route('admin.orders.confirm', $order), ['delivery_fee' => '120', 'note' => 'Outside Dhaka'])
            ->assertSessionHas('alert-type', 'success');
        $order->refresh();
        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame('120.00', (string) $order->delivery_fee);
        $this->assertSame('1720.00', (string) $order->grand_total);
        $history = $order->histories()->where('to_status', 'confirmed')->sole();
        $this->assertSame('80.00', (string) data_get($history->meta, 'delivery_fee.old'));
        $this->assertSame('120.00', (string) data_get($history->meta, 'delivery_fee.new'));

        // 5. The owner sends it to Steadfast and marks it shipped; a second click books nothing new.
        Http::fake([
            self::STEADFAST.'/create_order' => Http::response([
                'status' => 200,
                'message' => 'Consignment has been created successfully.',
                'consignment' => [
                    'consignment_id' => 5550001,
                    'invoice' => $order->order_number,
                    'tracking_code' => 'QA5550001',
                    'cod_amount' => 1720,
                    'status' => 'in_review',
                ],
            ]),
        ]);
        $this->actingAs($owner, 'admin')->post(route('admin.courier.book', $order), ['mark_shipped' => '1'])->assertRedirect();
        $this->actingAs($owner, 'admin')->post(route('admin.courier.book', $order), ['mark_shipped' => '1'])->assertRedirect();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['invoice'] === $order->order_number
            && $request['recipient_phone'] === '01812345678'
            && (string) $request['cod_amount'] === '1720');

        $shipment = CourierShipment::sole();
        $this->assertSame(ShipmentStatus::Booked, $shipment->status);
        $this->assertSame('QA5550001', $shipment->tracking_code);
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);

        // 6. Steadfast reports delivered through the webhook: delivered, but not paid.
        $this->postJson(route('webhooks.steadfast'), [
            'notification_type' => 'delivery_status',
            'consignment_id' => 5550001,
            'invoice' => $order->order_number,
            'status' => 'delivered',
            'cod_amount' => 1720,
        ], ['Authorization' => 'Bearer qa-webhook-token-0123456789'])->assertOk();
        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);

        // 7. The owner records the cash the courier handed over.
        $this->actingAs($owner, 'admin')->post(route('admin.payments.collect', $order), [
            'amount' => '1720',
            'paid_at' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        // 8. Expenses: the Steadfast charge (a delivery expense) and packaging.
        $courier = ExpenseCategory::where('is_delivery_expense', true)->firstOrFail();
        $packaging = ExpenseCategory::where('is_delivery_expense', false)->firstOrFail();
        foreach ([[$courier, 'Steadfast charges', '100'], [$packaging, 'Boxes', '50']] as [$cat, $title, $amount]) {
            $this->actingAs($owner, 'admin')->post(route('admin.expenses.store'), [
                'expense_category_id' => $cat->id,
                'title' => $title,
                'amount' => $amount,
                'expense_date' => now()->toDateString(),
            ])->assertSessionHasNoErrors();
        }

        // 9. The owner sees exactly how much was earned and the real profit.
        $summary = app(ReportService::class)->summary(DateRange::month((int) now()->year, (int) now()->month));
        $this->assertSame('1720.00', $summary['total_sales']);
        $this->assertSame('1720.00', $summary['collected']);
        $this->assertSame('0.00', $summary['outstanding_cod']);
        $this->assertSame('1600.00', $summary['product_revenue']);
        $this->assertSame('1000.00', $summary['product_cost']);
        $this->assertSame('600.00', $summary['gross_profit']);
        $this->assertSame('120.00', $summary['delivery_income']);
        $this->assertSame('100.00', $summary['delivery_expense']);
        $this->assertSame('50.00', $summary['other_expenses']);
        $this->assertSame('570.00', $summary['net_profit']); // 600 + 120 − 100 − 50
        $this->assertSame('400.00', $summary['total_discounts']);

        $this->actingAs($owner, 'admin')->get(route('admin.dashboard'))->assertOk()->assertSee('৳570');
        $this->actingAs($owner, 'admin')->get(route('admin.reports.index'))->assertOk()->assertSee('৳570');
    }
}
