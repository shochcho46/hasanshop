<?php

namespace Modules\Courier\Support;

/**
 * A courier API reply for the admin tools (balance, returns, payments, ...). Driver-agnostic.
 * $data is the decoded JSON body, already redacted; $error is an admin-safe message.
 */
final class CourierReply
{
    /** @param  array<int|string, mixed>|null  $data */
    public function __construct(
        public readonly bool $ok,
        public readonly ?int $httpStatus,
        public readonly ?array $data,
        public readonly ?string $error = null,
    ) {}

    public static function unsupported(): self
    {
        return new self(false, null, null, __('courier::accounts.errors.unsupported'));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->data ?? [], $key, $default);
    }

    /**
     * The useful part of the body: couriers often wrap results as {"status":200,"message":..,"data":[...]}.
     * Returns that "data" when present, otherwise the whole body without the status/message envelope.
     *
     * @return array<int|string, mixed>
     */
    public function payload(): array
    {
        $data = $this->data ?? [];

        if (isset($data['data']) && is_array($data['data'])) {
            return $data['data'];
        }

        if (array_is_list($data)) {
            return $data;
        }

        return array_diff_key($data, array_flip(['status', 'message', 'success']));
    }

    /** The courier's own message, if it sent one. */
    public function message(): ?string
    {
        $message = $this->data['message'] ?? null;

        return is_string($message) && $message !== '' ? $message : null;
    }
}
