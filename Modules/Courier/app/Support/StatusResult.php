<?php

namespace Modules\Courier\Support;

/** Outcome of CourierProvider::status(). $response is already redacted. */
final class StatusResult
{
    /** @param  array<string, mixed>|null  $response */
    private function __construct(
        public readonly bool $successful,
        public readonly ?string $status,
        public readonly ?string $error,
        public readonly ?array $response,
    ) {}

    public static function success(?string $status, ?array $response): self
    {
        return new self(true, CourierStatus::normalize($status), null, $response);
    }

    public static function failure(string $error, ?array $response = null): self
    {
        return new self(false, null, $error, $response);
    }
}
