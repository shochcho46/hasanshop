<?php

namespace Modules\Payment\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Payment\Database\Factories\PaymentTransactionFactory;
use Modules\Payment\Enums\TransactionStatus;

/**
 * One attempt at a gateway (one tran_id). transaction_id is unique, so a verified gateway payment
 * can only ever be recorded once.
 *
 * @property int $id
 * @property int $payment_id
 * @property string $gateway
 * @property string $transaction_id
 * @property ?string $val_id
 * @property TransactionStatus $status
 * @property string $amount
 * @property string $currency
 * @property ?array $request_payload
 * @property ?array $response_payload
 * @property ?Carbon $verified_at
 */
class PaymentTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'payment_id', 'gateway', 'transaction_id', 'val_id', 'status', 'amount', 'currency',
        'request_payload', 'response_payload', 'verified_at',
    ];

    protected $hidden = ['request_payload', 'response_payload'];

    protected function casts(): array
    {
        return [
            'payment_id' => 'integer',
            'amount' => 'decimal:2',
            'status' => TransactionStatus::class,
            'request_payload' => 'array',
            'response_payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    protected static function newFactory(): PaymentTransactionFactory
    {
        return PaymentTransactionFactory::new();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
