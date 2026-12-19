<?php

namespace Modules\Courier\Support;

/** Outcome of CourierProvider::book(). $request and $response are already redacted. */
final class BookingResult
{
    /**
     * @param  array<string, mixed>  $request
     * @param  array<string, mixed>|null  $response
     */
    private function __construct(
        public readonly bool $successful,
        public readonly ?string $consignmentId,
        public readonly ?string $trackingCode,
        public readonly ?string $courierStatus,
        public readonly ?string $error,
        public readonly array $request,
        public readonly ?array $response,
    ) {}

    public static function success(string $consignmentId, ?string $trackingCode, ?string $courierStatus, array $request, ?array $response): self
    {
        return new self(true, $consignmentId, $trackingCode, $courierStatus, null, $request, $response);
    }

    public static function failure(string $error, array $request, ?array $response = null): self
    {
        return new self(false, null, null, null, $error, $request, $response);
    }
}
