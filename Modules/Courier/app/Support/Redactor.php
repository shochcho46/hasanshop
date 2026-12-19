<?php

namespace Modules\Courier\Support;

/**
 * Removes credentials from anything we store or display: values under sensitive keys, and any
 * occurrence of the given secret strings anywhere in the data.
 */
final class Redactor
{
    public const MASK = '[redacted]';

    private const SENSITIVE_KEY = '/(api[-_ ]?key|secret|authori[sz]ation|password|bearer|webhook[-_ ]?token|access[-_ ]?token|^token$)/i';

    /**
     * @param  array<mixed>  $data
     * @param  list<string|null>  $secrets  exact values to scrub (e.g. the saved API key)
     * @return array<mixed>
     */
    public static function redact(array $data, array $secrets = []): array
    {
        $secrets = array_values(array_filter($secrets, fn ($s) => is_string($s) && strlen($s) >= 4));

        return self::walk($data, $secrets);
    }

    public static function isSensitiveKey(string|int $key): bool
    {
        return is_string($key) && preg_match(self::SENSITIVE_KEY, $key) === 1;
    }

    /** @param  list<string>  $secrets */
    public static function scrubString(string $value, array $secrets): string
    {
        foreach ($secrets as $secret) {
            if ($secret !== '' && str_contains($value, $secret)) {
                $value = str_replace($secret, self::MASK, $value);
            }
        }

        return $value;
    }

    /**
     * @param  array<mixed>  $data
     * @param  list<string>  $secrets
     * @return array<mixed>
     */
    private static function walk(array $data, array $secrets): array
    {
        foreach ($data as $key => $value) {
            if (self::isSensitiveKey($key)) {
                $data[$key] = self::MASK;
            } elseif (is_array($value)) {
                $data[$key] = self::walk($value, $secrets);
            } elseif (is_string($value)) {
                $data[$key] = self::scrubString($value, $secrets);
            }
        }

        return $data;
    }
}
