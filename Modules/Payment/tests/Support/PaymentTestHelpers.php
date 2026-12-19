<?php

namespace Modules\Payment\Tests\Support;

use App\Models\Admin;
use Illuminate\Support\Facades\Http;
use Modules\Order\Models\Order;
use Modules\Order\Tests\Support\OrderTestHelpers;
use Modules\Payment\Enums\TransactionStatus;
use Modules\Payment\Models\PaymentTransaction;
use Modules\Payment\Services\PaymentService;

trait PaymentTestHelpers
{
    use OrderTestHelpers;

    protected function configureSslCommerz(bool $onlineEnabled = true): void
    {
        $this->setting('checkout', 'online_payment_enabled', $onlineEnabled);
        $this->setting('payment', 'gateway', 'sslcommerz');
        $this->setting('payment', 'sslcommerz_store_id', 'teststore');
        $this->setting('payment', 'sslcommerz_store_password', 'teststore@ssl');
        $this->setting('payment', 'sandbox', true);
    }

    protected function onlineOrder(): Order
    {
        return $this->placeOrder([[$this->product(), 1]], ['payment_method' => 'online']);
    }

    protected function codOrder(): Order
    {
        return $this->placeOrder([[$this->product(), 1]]);
    }

    protected function fakeSessionSuccess(string $url = 'https://sandbox.sslcommerz.com/EasyCheckOut/testcde123'): void
    {
        Http::fake([
            'sandbox.sslcommerz.com/gwprocess/*' => Http::response([
                'status' => 'SUCCESS',
                'failedreason' => '',
                'sessionkey' => 'ABC123SESSION',
                'GatewayPageURL' => $url,
            ]),
        ]);
    }

    /** Start the gateway session (faked) and return the pending transaction. */
    protected function startPayment(Order $order): PaymentTransaction
    {
        $this->fakeSessionSuccess();
        app(PaymentService::class)->initiate($order);

        return PaymentTransaction::query()->where('status', TransactionStatus::Pending->value)->latest('id')->firstOrFail();
    }

    /** A validation API answer for the transaction. */
    protected function validationResponse(PaymentTransaction $transaction, array $overrides = []): array
    {
        return $overrides + [
            'status' => 'VALID',
            'tran_date' => now()->format('Y-m-d H:i:s'),
            'tran_id' => $transaction->transaction_id,
            'val_id' => 'VAL123456',
            'amount' => (string) $transaction->amount,
            'store_amount' => (string) $transaction->amount,
            'currency' => 'BDT',
            'bank_tran_id' => 'BANK987654',
            'card_type' => 'BKASH-BKash',
            'currency_type' => 'BDT',
            'currency_amount' => (string) $transaction->amount,
            'risk_level' => '0',
        ];
    }

    protected function fakeValidation(array $response): void
    {
        Http::fake(['sandbox.sslcommerz.com/validator/*' => Http::response($response)]);
    }

    protected function admin(array $permissions = ['payments.view', 'payments.collect']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }
}
