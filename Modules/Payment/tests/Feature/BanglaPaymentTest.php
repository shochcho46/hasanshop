<?php

namespace Modules\Payment\Tests\Feature;

use App\Support\Money;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\ViewErrorBag;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Payment\Enums\PaymentRecordStatus;
use Modules\Payment\Gateways\CashOnDelivery;
use Modules\Payment\Models\Payment;
use Modules\Payment\Services\PaymentService;
use Modules\Payment\Tests\Support\PaymentTestHelpers;
use Tests\Feature\I18n\I18nTestCase;

/** Bangla i18n: admin payments page, the collect modal and messages, labels and the customer payment page. */
class BanglaPaymentTest extends I18nTestCase
{
    use PaymentTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    public function test_labels_follow_the_locale(): void
    {
        $this->assertSame('Cash on delivery', Payment::labelFor('cod'));
        $this->assertSame('Completed', PaymentRecordStatus::Completed->label());
        $this->assertSame('Cash on delivery', app(CashOnDelivery::class)->label());

        app()->setLocale('bn');
        $this->assertSame('ক্যাশ অন ডেলিভারি', Payment::labelFor('cod'));
        $this->assertSame('ম্যানুয়াল', Payment::labelFor('manual'));
        $this->assertSame('সম্পন্ন', PaymentRecordStatus::Completed->label());
        $this->assertSame('ক্যাশ অন ডেলিভারি', app(CashOnDelivery::class)->label());
        app()->setLocale('en');
    }

    public function test_admin_payments_page_is_bangla_with_bangla_digits(): void
    {
        $order = $this->codOrder();
        $admin = $this->admin();
        app(PaymentService::class)->recordCollection($order, Money::of('500.00'), now(), $admin);

        $this->actingAs($admin, 'admin')->get(route('admin.payments.index').'?lang=bn')
            ->assertOk()
            ->assertSee('ক্যাশ অন ডেলিভারির টাকা আদায় ও যাচাই করা অনলাইন পেমেন্ট।')
            ->assertSee('আদায় হয়েছে')
            ->assertSee('ক্যাশ অন ডেলিভারি')
            ->assertSee('সম্পন্ন')
            ->assertSee('৳৫০০')
            ->assertSee('যেমন ORD-…')
            ->assertSee($order->order_number)
            ->assertDontSee('Pending online')
            ->assertDontSee('৳500');
    }

    public function test_collect_messages_are_bangla(): void
    {
        $order = $this->codOrder();
        $admin = $this->admin();
        $outstanding = Money::of((string) $order->grand_total);

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.payments.collect', $order), ['amount' => '99999', 'paid_at' => now()->toDateString()])
            ->assertSessionHasErrors(['amount' => 'টাকার পরিমাণ বাকির ('.bn_digits($outstanding->format()).') চেয়ে বেশি।'], null, 'collectPayment');

        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.payments.collect', $order), ['amount' => '300', 'paid_at' => now()->toDateString()])
            ->assertSessionHas('message', '৳৩০০ পেমেন্ট রেকর্ড করা হয়েছে। অর্ডারটি এখন '.__('order::payment.status.partially_paid', [], 'bn').'।');

        $payment = Payment::query()->latest('id')->firstOrFail();
        $this->actingAs($admin, 'admin')->withSession(['locale' => 'bn'])
            ->post(route('admin.payments.refund', $payment))
            ->assertSessionHas('message', 'পেমেন্টটি রিফান্ড হিসেবে চিহ্নিত হয়েছে।');
    }

    public function test_collect_modal_renders_in_bangla(): void
    {
        $order = $this->codOrder();
        app()->setLocale('bn');

        $html = view('payment::admin.partials.collect-modal', ['order' => $order, 'errors' => new ViewErrorBag])->render();

        $this->assertStringContainsString('পেমেন্ট রেকর্ড করুন · '.$order->order_number, $html);
        $this->assertStringContainsString('অর্ডারের মোট', $html);
        $this->assertStringContainsString(money($order->grand_total), $html);
        $this->assertStringContainsString('value="'.Money::of((string) $order->grand_total)->toDecimal().'"', $html);
        $this->assertStringNotContainsString('Full amount', $html);
        app()->setLocale('en');
    }

    public function test_customer_payment_page_is_bangla(): void
    {
        $this->configureSslCommerz();
        $order = $this->onlineOrder();

        $this->get(route('shop.payment.show', ['token' => $order->tracking_token, 'result' => 'failed', 'lang' => 'bn']))
            ->assertOk()
            ->assertSee('পেমেন্ট সম্পন্ন করুন')
            ->assertSee('আপনার পেমেন্ট সম্পন্ন হয়নি।')
            ->assertSee('SSLCommerz দিয়ে '.money($order->grand_total).' পরিশোধ করুন')
            ->assertSee('তার বদলে ক্যাশ অন ডেলিভারিতে পরিশোধ করুন')
            ->assertSee($order->order_number)
            ->assertDontSee('Complete your payment')
            ->assertDontSee('did not go through');

        $this->withSession(['locale' => 'bn'])->post(route('shop.payment.cod', $order->tracking_token))
            ->assertSessionHas('message', 'আপনার অর্ডারের টাকা ক্যাশ অন ডেলিভারিতে দিতে হবে।');
    }

    public function test_cancelled_order_refusal_is_bangla(): void
    {
        $this->configureSslCommerz();
        $order = $this->onlineOrder();
        app(OrderStateMachine::class)->transition($order, OrderStatus::Cancelled, Actor::system());

        $this->withSession(['locale' => 'bn'])->post(route('shop.payment.pay', $order->fresh()->tracking_token))
            ->assertSessionHas('message', 'এই অর্ডারের টাকা অনলাইনে দেওয়া যাবে না।');
    }
}
