<?php

namespace Modules\Order\DataTransferObjects;

use Illuminate\Validation\ValidationException;
use Modules\User\Support\PhoneNormalizer;

/**
 * Validated checkout input. The phone is always stored in canonical form (PhoneNormalizer).
 * Prices never travel in this object: CheckoutService re-prices everything from the products table.
 */
final class CheckoutData
{
    private function __construct(
        public readonly string $name,
        public readonly string $phone,
        public readonly string $address,
        public readonly ?string $zone,
        public readonly string $paymentMethod,
        public readonly ?string $note,
        public readonly ?string $idempotencyKey,
        public readonly ?string $ipAddress = null,
        public readonly ?string $userAgent = null,
    ) {}

    /**
     * @param  array{name: string, phone: string, address: string, zone?: ?string, payment_method: string, note?: ?string, idempotency_key?: ?string}  $data
     *
     * @throws ValidationException when the phone is not a valid Bangladeshi mobile number
     */
    public static function fromArray(array $data, ?string $ipAddress = null, ?string $userAgent = null): self
    {
        $phone = PhoneNormalizer::normalize($data['phone'] ?? null);

        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('order::checkout.invalid_phone')]);
        }

        $zone = isset($data['zone']) && $data['zone'] !== '' ? (string) $data['zone'] : null;
        $note = isset($data['note']) ? trim((string) $data['note']) : null;
        $key = isset($data['idempotency_key']) ? trim((string) $data['idempotency_key']) : null;

        return new self(
            name: trim((string) $data['name']),
            phone: $phone,
            address: trim((string) $data['address']),
            zone: $zone,
            paymentMethod: (string) $data['payment_method'],
            note: $note === '' ? null : $note,
            idempotencyKey: $key === '' ? null : $key,
            ipAddress: $ipAddress,
            userAgent: $userAgent !== null ? mb_substr($userAgent, 0, 255) : null,
        );
    }
}
