<?php

namespace Modules\Payment\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentStatus;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\Payment\Enums\PaymentRecordStatus;
use Modules\Payment\Enums\TransactionStatus;
use Modules\Payment\Events\PaymentRecorded;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentTransaction;
use Modules\Payment\Services\PaymentService;
use Modules\Payment\Tests\Support\PaymentTestHelpers;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class SslCommerzPaymentTest extends TestCase
{
    use PaymentTestHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->configureSslCommerz();
    }

    public function test_online_checkout_creates_a_pending_payment_and_redirects_to_the_gateway(): void
    {
        $this->fakeSessionSuccess('https://sandbox.sslcommerz.com/EasyCheckOut/testcde999');
        $this->addToSessionCart($this->product(), 1);

        $response = $this->post(route('shop.checkout.store'), $this->checkoutPayload(['payment_method' => 'online']));
        $order = Order::sole();
        $response->assertRedirect(route('shop.payment.start', $order->tracking_token));

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $payment = Payment::sole();
        $this->assertSame('sslcommerz', $payment->method);
        $this->assertSame(PaymentRecordStatus::Pending, $payment->status);
        $this->assertSame((string) $order->grand_total, (string) $payment->amount);

        $this->get(route('shop.payment.start', $order->tracking_token))
            ->assertRedirect('https://sandbox.sslcommerz.com/EasyCheckOut/testcde999');

        $transaction = PaymentTransaction::sole();
        $this->assertSame($order->order_number.'-1', $transaction->transaction_id);
        $this->assertSame(TransactionStatus::Pending, $transaction->status);
        $this->assertArrayNotHasKey('store_passwd', $transaction->request_payload);
        $this->assertSame($order->order_number.'-1', $transaction->request_payload['tran_id']);
        $this->assertStringNotContainsString('teststore@ssl', json_encode($transaction->getAttributes()));

        Http::assertSent(function (HttpRequest $request) use ($order) {
            return str_starts_with($request->url(), 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php')
                && $request['store_id'] === 'teststore'
                && $request['store_passwd'] === 'teststore@ssl'
                && $request['total_amount'] === (string) $order->grand_total
                && $request['currency'] === 'BDT'
                && $request['shipping_method'] === 'NO'
                && $request['product_profile'] === 'general'
                && $request['success_url'] === route('payment.sslcommerz.success')
                && $request['ipn_url'] === route('webhooks.sslcommerz.ipn');
        });
    }

    public function test_live_mode_uses_the_live_gateway_and_retries_get_a_new_tran_id(): void
    {
        $this->setting('payment', 'sandbox', false);
        Http::fake(['securepay.sslcommerz.com/gwprocess/*' => Http::response([
            'status' => 'SUCCESS', 'GatewayPageURL' => 'https://securepay.sslcommerz.com/EasyCheckOut/x1',
        ])]);
        $order = $this->onlineOrder();

        app(PaymentService::class)->initiate($order);
        app(PaymentService::class)->initiate($order);

        $this->assertSame([$order->order_number.'-1', $order->order_number.'-2'], PaymentTransaction::orderBy('id')->pluck('transaction_id')->all());
        $this->assertSame(1, Payment::count());
    }

    public function test_a_rejected_session_shows_the_retry_page_with_an_error(): void
    {
        Http::fake(['sandbox.sslcommerz.com/gwprocess/*' => Http::response(['status' => 'FAILED', 'failedreason' => 'Store Credential Error Or Store is De-active'])]);
        $order = $this->onlineOrder();

        $this->get(route('shop.payment.start', $order->tracking_token))
            ->assertRedirect(route('shop.payment.show', $order->tracking_token))
            ->assertSessionHas('alert-type', 'error');

        $this->assertSame(TransactionStatus::Failed, PaymentTransaction::sole()->status);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
    }

    public function test_success_callback_with_an_invalid_validation_is_not_paid(): void
    {
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);
        $this->fakeValidation($this->validationResponse($transaction, ['status' => 'INVALID_TRANSACTION']));

        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $transaction->transaction_id, 'val_id' => 'VAL123456', 'status' => 'VALID', 'amount' => (string) $order->grand_total])
            ->assertStatus(303)
            ->assertRedirect(route('shop.payment.show', ['token' => $order->tracking_token, 'result' => 'unverified']));

        $order->refresh();
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame('0.00', (string) $order->paid_amount);
        $this->assertSame(PaymentRecordStatus::Pending, Payment::sole()->status);
        $this->assertSame(TransactionStatus::Pending, $transaction->fresh()->status);
    }

    public function test_valid_response_with_the_wrong_amount_is_not_paid(): void
    {
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);
        $this->fakeValidation($this->validationResponse($transaction, ['amount' => '10.00', 'currency_amount' => '10.00']));

        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $transaction->transaction_id, 'val_id' => 'VAL123456']);

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(PaymentRecordStatus::Pending, Payment::sole()->status);
        $this->assertSame(TransactionStatus::Rejected, $transaction->fresh()->status);
    }

    public function test_valid_response_in_another_currency_is_not_paid(): void
    {
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);
        $this->fakeValidation($this->validationResponse($transaction, ['currency_type' => 'USD']));

        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $transaction->transaction_id, 'val_id' => 'VAL123456']);

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
    }

    public function test_valid_response_with_the_correct_amount_is_paid_exactly_once(): void
    {
        Event::fake([PaymentRecorded::class]);
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);
        $this->fakeValidation($this->validationResponse($transaction));

        $payload = ['tran_id' => $transaction->transaction_id, 'val_id' => 'VAL123456', 'status' => 'VALID'];

        $this->post(route('payment.sslcommerz.success'), $payload)
            ->assertStatus(303)
            ->assertRedirect(route('shop.order.success', $order->tracking_token));

        // Replays (browser refresh, IPN after the redirect): nothing new is recorded.
        $this->post(route('payment.sslcommerz.success'), $payload)->assertRedirect(route('shop.order.success', $order->tracking_token));
        $this->postJson(route('webhooks.sslcommerz.ipn'), $payload)->assertOk()->assertJsonPath('data.status', 'already_processed');

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame((string) $order->grand_total, (string) $order->paid_amount);
        $this->assertSame(OrderStatus::Pending, $order->status, 'Paying does not confirm the order.');

        $this->assertSame(1, Payment::count());
        $payment = Payment::sole();
        $this->assertSame(PaymentRecordStatus::Completed, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('BANK987654', $payment->reference);

        $this->assertSame(1, PaymentTransaction::count());
        $transaction->refresh();
        $this->assertSame(TransactionStatus::Verified, $transaction->status);
        $this->assertSame('VAL123456', $transaction->val_id);
        $this->assertNotNull($transaction->verified_at);

        // The validation API was called once, with the store credentials, server-side.
        Http::assertSent(fn (HttpRequest $r) => str_starts_with($r->url(), 'https://sandbox.sslcommerz.com/validator/api/validationserverAPI.php')
            && $r['val_id'] === 'VAL123456' && $r['store_id'] === 'teststore' && $r['format'] === 'json');
        $this->assertCount(1, collect(Http::recorded())->filter(fn ($pair) => str_contains($pair[0]->url(), 'validationserverAPI')));

        Event::assertDispatchedTimes(PaymentRecorded::class, 1);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'changed_by_type' => 'payment']);
    }

    public function test_a_forged_success_post_without_val_id_is_rejected(): void
    {
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);

        $this->post(route('payment.sslcommerz.success'), [
            'tran_id' => $transaction->transaction_id, 'status' => 'VALID', 'amount' => (string) $order->grand_total,
        ])->assertRedirect(route('shop.payment.show', ['token' => $order->tracking_token, 'result' => 'unverified']));

        // Unknown transaction: plain 400.
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => 'ORD-000000-99999-1', 'val_id' => 'X', 'status' => 'VALID'])
            ->assertStatus(400);
        $this->post(route('payment.sslcommerz.success'), ['status' => 'VALID'])->assertStatus(400);

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(PaymentRecordStatus::Pending, Payment::sole()->status);
        $this->assertCount(0, collect(Http::recorded())->filter(fn ($pair) => str_contains($pair[0]->url(), 'validationserverAPI')));
    }

    public function test_fail_and_cancel_callbacks_show_the_retry_page_and_change_nothing(): void
    {
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);

        $this->post(route('payment.sslcommerz.fail'), ['tran_id' => $transaction->transaction_id, 'status' => 'FAILED'])
            ->assertRedirect(route('shop.payment.show', ['token' => $order->tracking_token, 'result' => 'failed']));
        $this->post(route('payment.sslcommerz.cancel'), ['tran_id' => $transaction->transaction_id, 'status' => 'CANCELLED'])
            ->assertRedirect(route('shop.payment.show', ['token' => $order->tracking_token, 'result' => 'cancelled']));

        $this->get(route('shop.payment.show', ['token' => $order->tracking_token, 'result' => 'failed']))
            ->assertOk()
            ->assertSee('did not go through')
            ->assertSee(route('shop.payment.pay', $order->tracking_token), false)
            ->assertSee(route('shop.payment.cod', $order->tracking_token), false);

        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_ipn_verifies_server_side_and_marks_paid(): void
    {
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);
        $this->fakeValidation($this->validationResponse($transaction));

        $this->postJson(route('webhooks.sslcommerz.ipn'), ['tran_id' => $transaction->transaction_id, 'val_id' => 'VAL123456', 'status' => 'VALID'])
            ->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.status', 'valid');

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);

        $this->postJson(route('webhooks.sslcommerz.ipn'), ['tran_id' => 'nope', 'val_id' => 'x'])->assertNotFound();
    }

    public function test_gateway_callbacks_are_outside_the_web_group_so_no_csrf_or_session(): void
    {
        foreach (['payment.sslcommerz.success', 'payment.sslcommerz.fail', 'payment.sslcommerz.cancel'] as $name) {
            $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();
            $this->assertNotContains('web', $middleware, $name);
        }

        $this->assertContains('api', Route::getRoutes()->getByName('webhooks.sslcommerz.ipn')->gatherMiddleware());
    }

    public function test_customer_can_switch_a_pending_online_order_to_cod(): void
    {
        $order = $this->onlineOrder();
        $this->startPayment($order);

        $this->post(route('shop.payment.cod', $order->tracking_token))
            ->assertRedirect(route('shop.order.success', $order->tracking_token));

        $order->refresh();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(PaymentRecordStatus::Failed, Payment::sole()->status);

        // A late valid callback for the abandoned attempt cannot mark it paid.
        $transaction = PaymentTransaction::sole();
        $this->fakeValidation($this->validationResponse($transaction));
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $transaction->transaction_id, 'val_id' => 'VAL123456']);
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
        $this->assertSame(TransactionStatus::Rejected, $transaction->fresh()->status);
    }

    public function test_switch_to_cod_is_refused_when_cod_is_disabled(): void
    {
        $order = $this->onlineOrder();
        $this->setting('checkout', 'cod_enabled', false);

        $this->get(route('shop.payment.show', $order->tracking_token))->assertOk()
            ->assertDontSee(route('shop.payment.cod', $order->tracking_token), false);

        $this->post(route('shop.payment.cod', $order->tracking_token))
            ->assertRedirect(route('shop.payment.show', $order->tracking_token))
            ->assertSessionHas('alert-type', 'error');

        $this->assertSame('online', $order->fresh()->payment_method);
    }

    public function test_cancelling_the_order_fails_pending_payments_and_blocks_late_payment(): void
    {
        $order = $this->onlineOrder();
        $transaction = $this->startPayment($order);

        app(OrderStateMachine::class)->transition($order, OrderStatus::Cancelled, Actor::system(), 'Customer request');

        $this->assertSame(PaymentRecordStatus::Failed, Payment::sole()->status);
        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);

        $this->fakeValidation($this->validationResponse($transaction));
        $this->post(route('payment.sslcommerz.success'), ['tran_id' => $transaction->transaction_id, 'val_id' => 'VAL123456']);

        $this->assertSame(PaymentStatus::Failed, $order->fresh()->payment_status);
        $this->assertSame(TransactionStatus::Rejected, $transaction->fresh()->status);

        // Retrying is no longer possible.
        $this->get(route('shop.payment.start', $order->tracking_token))
            ->assertRedirect(route('shop.payment.show', $order->tracking_token));
        $this->assertSame(1, PaymentTransaction::count());
    }

    public function test_gateway_not_configured_reports_cleanly(): void
    {
        $order = $this->onlineOrder();
        app(SettingService::class)->forget('payment.sslcommerz_store_id');

        $this->get(route('shop.payment.show', $order->tracking_token))->assertOk()->assertSee('not available right now');
        $this->get(route('shop.payment.start', $order->tracking_token))
            ->assertRedirect(route('shop.payment.show', $order->tracking_token))
            ->assertSessionHas('message', 'Online payment is not available right now.');

        $this->assertSame(0, PaymentTransaction::count());
        Http::assertNothingSent();
    }

    public function test_payment_page_for_unknown_token_is_404_and_paid_orders_go_to_success(): void
    {
        $this->get(route('shop.payment.show', str_repeat('a', 40)))->assertNotFound();

        $order = $this->codOrder();
        $this->get(route('shop.payment.show', $order->tracking_token))->assertRedirect(route('shop.order.success', $order->tracking_token));
    }
}
