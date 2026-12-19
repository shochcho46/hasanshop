<?php

namespace Modules\Payment\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Payment\Enums\TransactionStatus;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentTransaction;

/** @extends Factory<PaymentTransaction> */
class PaymentTransactionFactory extends Factory
{
    protected $model = PaymentTransaction::class;

    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->pending(),
            'gateway' => 'sslcommerz',
            'transaction_id' => 'TEST-'.Str::upper(Str::random(12)),
            'status' => TransactionStatus::Pending,
            'amount' => '500.00',
            'currency' => 'BDT',
        ];
    }
}
