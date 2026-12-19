<?php

namespace Modules\Payment\Support;

use App\Support\Money;
use Modules\Payment\Models\PaymentTransaction;

/**
 * Outcome of a server-side verification. Only VALID results may mark an order paid, and only
 * PaymentService does that (under a lock, exactly once).
 */
final class VerificationResult
{
    public const VALID = 'valid';

    public const ALREADY_PROCESSED = 'already_processed';

    public const MISSING_DATA = 'missing_data';

    public const UNKNOWN_TRANSACTION = 'unknown_transaction';

    public const INVALID = 'invalid';

    public const AMOUNT_MISMATCH = 'amount_mismatch';

    public const CURRENCY_MISMATCH = 'currency_mismatch';

    public const GATEWAY_ERROR = 'gateway_error';

    public const NOT_CONFIGURED = 'not_configured';

    /**
     * @param  array<string, mixed>  $response  the gateway validation response (no credentials)
     */
    private function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly ?PaymentTransaction $transaction = null,
        public readonly ?string $valId = null,
        public readonly ?Money $amount = null,
        public readonly ?string $reference = null,
        public readonly array $response = [],
    ) {}

    public static function valid(PaymentTransaction $transaction, string $valId, Money $amount, ?string $reference, array $response): self
    {
        return new self(self::VALID, 'Payment verified with the gateway.', $transaction, $valId, $amount, $reference, $response);
    }

    public static function failed(string $status, string $message, ?PaymentTransaction $transaction = null, array $response = []): self
    {
        return new self($status, $message, $transaction, response: $response);
    }

    public function isValid(): bool
    {
        return $this->status === self::VALID;
    }
}
