<?php

namespace Modules\Payment\Enums;

/**
 * payment_transactions.status.
 * - pending: sent to the gateway, waiting for a verified callback / IPN
 * - verified: the gateway's validation API confirmed it and the payment was recorded (exactly once)
 * - failed: the gateway session could not be created
 * - rejected: the gateway says it is valid but it cannot be accepted (wrong amount/currency, order
 *   cancelled or already paid); needs a manual review / refund
 */
enum TransactionStatus: string
{
    case Pending = 'pending';
    case Verified = 'verified';
    case Failed = 'failed';
    case Rejected = 'rejected';
}
