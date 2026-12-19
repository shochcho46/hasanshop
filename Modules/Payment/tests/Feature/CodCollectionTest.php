<?php

namespace Modules\Payment\Tests\Feature;

use App\Support\Money;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Payment\Enums\PaymentRecordStatus;
use Modules\Payment\Events\PaymentRecorded;
use Modules\Payment\Events\PaymentRefunded;
use Modules\Payment\Exceptions\PaymentNotAllowed;
use Modules\Payment\Models\Payment;
use Modules\Payment\Services\PaymentService;
use Modules\Payment\Tests\Support\PaymentTestHelpers;
use Tests\TestCase;

class CodCollectionTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function service(): PaymentService
    {
        return app(PaymentService::class);
    }

    public function test_cod_order_starts_unpaid_without_a_payment_row(): void
    {
        $order = $this->codOrder();

        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(0, Payment::count());
        $this->assertTrue($this->service()->outstanding($order)->equals(Money::of((string) $order->grand_total)));
    }

    public function test_partial_collection_then_full_amount_gives_paid(): void
    {
        Event::fake([PaymentRecorded::class]);
        $order = $this->codOrder();
        $admin = $this->admin();
        $total = Money::of((string) $order->grand_total);
        $first = Money::of('300.00');

        $this->service()->recordCollection($order, $first, now()->subDay(), $admin, 'Rider handed over part');
        $order->refresh();
        $this->assertSame(PaymentStatus::PartiallyPaid, $order->payment_status);
        $this->assertSame('300.00', (string) $order->paid_amount);
        $this->assertTrue($this->service()->outstanding($order)->equals($total->subtract($first)));

        $this->service()->recordCollection($order, $total->subtract($first), now(), $admin);
        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame($total->toDecimal(), (string) $order->paid_amount);
        $this->assertTrue($this->service()->outstanding($order)->isZero());

        $payments = Payment::orderBy('id')->get();
        $this->assertCount(2, $payments);
        $this->assertSame(['cod', 'cod'], $payments->pluck('method')->all());
        $this->assertTrue($payments->every(fn (Payment $p) => $p->status === PaymentRecordStatus::Completed && $p->collected_by_admin_id === $admin->id));
        $this->assertSame(now()->subDay()->toDateString(), $payments[0]->paid_at->toDateString());
        Event::assertDispatchedTimes(PaymentRecorded::class, 2);
    }

    public function test_over_collection_and_non_positive_amounts_are_rejected(): void
    {
        $order = $this->codOrder();
        $admin = $this->admin();
        $over = Money::of((string) $order->grand_total)->add(Money::of('0.01'));

        foreach ([$over, Money::zero(), Money::of('-5')] as $amount) {
            try {
                $this->service()->recordCollection($order, $amount, now(), $admin);
                $this->fail('Expected a validation error for '.$amount->toDecimal());
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('amount', $e->errors());
            }
        }

        // After a partial collection the limit is the remaining balance.
        $this->service()->recordCollection($order, Money::of('100'), now(), $admin);
        $this->expectException(ValidationException::class);
        $this->service()->recordCollection($order->fresh(), Money::of((string) $order->grand_total), now(), $admin);
    }

    public function test_future_dates_and_cancelled_orders_are_rejected(): void
    {
        $order = $this->codOrder();
        $admin = $this->admin();

        try {
            $this->service()->recordCollection($order, Money::of('100'), now()->addDays(2), $admin);
            $this->fail('Future date accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('paid_at', $e->errors());
        }

        app(OrderStateMachine::class)->transition($order, OrderStatus::Cancelled, Actor::admin($admin));

        $this->expectException(ValidationException::class);
        $this->service()->recordCollection($order->fresh(), Money::of('100'), now(), $admin);
    }

    public function test_delivered_status_does_not_set_paid(): void
    {
        $order = $this->codOrder();
        $machine = app(OrderStateMachine::class);

        foreach ([OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered] as $status) {
            $machine->transition($order, $status, Actor::system());
        }

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame('0.00', (string) $order->paid_amount);
        $this->assertSame(0, Payment::count());
    }

    public function test_refund_recalculates_the_order_payment_status(): void
    {
        Event::fake([PaymentRefunded::class]);
        $order = $this->codOrder();
        $admin = $this->admin();
        $total = Money::of((string) $order->grand_total);

        $part = $this->service()->recordCollection($order, Money::of('200'), now(), $admin);
        $rest = $this->service()->recordCollection($order, $total->subtract(Money::of('200')), now(), $admin);

        $this->service()->markRefunded($rest, $admin, 'Returned item');
        $order->refresh();
        $this->assertSame(PaymentStatus::PartiallyPaid, $order->payment_status);
        $this->assertSame('200.00', (string) $order->paid_amount);

        $this->service()->markRefunded($part, $admin);
        $order->refresh();
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertSame('0.00', (string) $order->paid_amount);
        $this->assertSame(PaymentRecordStatus::Refunded, $part->fresh()->status);

        $this->expectException(PaymentNotAllowed::class);
        $this->service()->markRefunded($part, $admin);
    }

    public function test_admin_records_a_collection_through_the_route(): void
    {
        $order = $this->codOrder();
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.payments.index'))
            ->post(route('admin.payments.collect', $order), ['amount' => '150.50', 'paid_at' => now()->toDateString(), 'note' => 'Cash'])
            ->assertRedirect(route('admin.payments.index'))
            ->assertSessionHas('alert-type', 'success');

        $this->assertSame('150.50', (string) $order->fresh()->paid_amount);
        $this->assertSame(PaymentStatus::PartiallyPaid, $order->fresh()->payment_status);

        // Over-collection through HTTP: error bag, nothing recorded.
        $this->actingAs($admin, 'admin')
            ->from(route('admin.payments.index'))
            ->post(route('admin.payments.collect', $order), ['amount' => '999999', 'paid_at' => now()->toDateString()])
            ->assertSessionHasErrors('amount', null, 'collectPayment');

        // JSON + validation.
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.payments.collect', $order), ['amount' => 'abc', 'paid_at' => now()->addDay()->toDateString()])
            ->assertStatus(422)->assertJsonValidationErrors(['amount', 'paid_at']);

        $outstanding = $this->service()->outstanding($order->fresh())->toDecimal();
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.payments.collect', $order), ['amount' => $outstanding, 'paid_at' => now()->toDateString()])
            ->assertCreated()
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.outstanding', '0.00');

        $this->assertSame(2, Payment::count());
    }

    public function test_collection_and_listing_require_permissions(): void
    {
        $order = $this->codOrder();
        $viewer = $this->admin(['payments.view']);
        $nobody = $this->admin([]);

        $this->get(route('admin.payments.index'))->assertRedirect(route('adminLogin'));
        $this->post(route('admin.payments.collect', $order), ['amount' => '100', 'paid_at' => now()->toDateString()])->assertRedirect(route('adminLogin'));

        $this->actingAs($viewer, 'admin')
            ->post(route('admin.payments.collect', $order), ['amount' => '100', 'paid_at' => now()->toDateString()])
            ->assertForbidden();
        $this->actingAs($nobody, 'admin')->get(route('admin.payments.index'))->assertForbidden();

        $this->assertSame(0, Payment::count());
    }

    public function test_payments_index_filters_and_totals(): void
    {
        $admin = $this->admin();
        $cod = $this->codOrder();
        $this->service()->recordCollection($cod, Money::of('120'), now(), $admin);
        $this->service()->recordCollection($cod, Money::of('80.50'), now()->subDays(10), $admin);
        Payment::factory()->pending()->create(['method' => 'sslcommerz', 'amount' => '999.00']);

        $this->actingAs($admin, 'admin')->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('Payments')
            ->assertSee('৳200.50')
            ->assertSee('৳999')
            ->assertSee($cod->order_number);

        $this->actingAs($admin, 'admin')->get(route('admin.payments.index', ['from' => now()->subDay()->toDateString()]))
            ->assertOk()->assertSee('৳120')->assertDontSee('৳200.50');

        $this->actingAs($admin, 'admin')->get(route('admin.payments.index', ['method' => 'sslcommerz', 'status' => 'pending']))
            ->assertOk()->assertDontSee($cod->order_number);

        $this->actingAs($admin, 'admin')->get(route('admin.payments.index', ['status' => 'bogus']))
            ->assertSessionHasErrors('status');
    }

    public function test_admin_refund_route(): void
    {
        $admin = $this->admin();
        $order = $this->codOrder();
        $payment = $this->service()->recordCollection($order, Money::of('100'), now(), $admin);

        $this->actingAs($admin, 'admin')->from(route('admin.payments.index'))
            ->post(route('admin.payments.refund', $payment), ['note' => 'Customer returned'])
            ->assertRedirect(route('admin.payments.index'))->assertSessionHas('alert-type', 'success');

        $this->assertSame(PaymentRecordStatus::Refunded, $payment->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $order->fresh()->payment_status);

        $this->actingAs($this->admin(['payments.view']), 'admin')
            ->post(route('admin.payments.refund', $payment))->assertForbidden();
    }

    public function test_collect_modal_partial_renders_for_an_order(): void
    {
        $order = $this->codOrder();
        $this->actingAs($this->admin(), 'admin');

        $html = view('payment::admin.partials.collect-modal', ['order' => $order])
            ->with('errors', new ViewErrorBag)
            ->render();

        $this->assertStringContainsString('id="collectPaymentModal"', $html);
        $this->assertStringContainsString(route('admin.payments.collect', $order), $html);
        $this->assertStringContainsString('value="'.Money::of((string) $order->grand_total)->toDecimal().'"', $html);
    }
}
