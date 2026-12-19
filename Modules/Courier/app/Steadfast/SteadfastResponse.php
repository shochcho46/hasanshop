<?php

namespace Modules\Courier\Steadfast;

/** A Steadfast API reply. $data is the decoded JSON body, already redacted; $error is admin-safe. */
final class SteadfastResponse
{
    /** @param  array<string, mixed>|null  $data */
    public function __construct(
        public readonly bool $ok,
        public readonly ?int $httpStatus,
        public readonly ?array $data,
        public readonly ?string $error = null,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->data ?? [], $key, $default);
    }
}
