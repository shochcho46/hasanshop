<?php

namespace Modules\Setting\Services;

use App\Support\Localization;
use App\Support\Money;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Modules\Setting\Models\Setting;
use Modules\Setting\Support\SettingSchema;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/**
 * Database-backed, cached key/value settings store.
 *
 * - Read:  get('delivery.default_fee', 80) / group('delivery') / publicSettings()
 * - Write: set(), setMany(), forget(), saveGroupForm()
 *
 * All rows are cached forever under `settings.all` (raw values; secrets stay encrypted
 * inside the cache) and every write busts that cache. Bound as a scoped singleton so
 * queue workers / Octane get a fresh in-memory copy per job or request.
 */
class SettingService
{
    public const CACHE_KEY = 'settings.all';

    /** Disk used only to resolve and clean up legacy path-based setting assets. */
    public const FILE_DISK = 'public';

    public const FILE_DIRECTORY = 'settings';

    /** @var array<string, array{type: string, value: string|null, encrypted: bool}>|null */
    private ?array $loaded = null;

    /**
     * Read a setting by "group.key". When no row exists, $default is returned,
     * falling back to the schema default when $default is null.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        [$group, $name] = $this->split($key);
        $rows = $this->all();

        if (! array_key_exists("{$group}.{$name}", $rows)) {
            return $default ?? SettingSchema::defaultFor($group, $name);
        }

        $row = $rows["{$group}.{$name}"];

        return $this->decode($row['value'], $row['type'], $row['encrypted']);
    }

    /** Whether a stored, non-empty value exists for "group.key" (useful for secrets). */
    public function has(string $key): bool
    {
        [$group, $name] = $this->split($key);
        $row = $this->all()["{$group}.{$name}"] ?? null;

        if ($row === null) {
            return false;
        }

        if ($row['value'] !== null && $row['value'] !== '') {
            return true;
        }

        if ($row['type'] !== 'file') {
            return false;
        }

        $setting = Setting::query()->where('group', $group)->where('key', $name)->first();

        return $setting?->getFirstMedia($setting->fileCollectionName()) !== null;
    }

    /**
     * Write one setting. $type defaults to the schema type for known keys, otherwise "string".
     */
    public function set(string $group, string $key, mixed $value, ?string $type = null): void
    {
        $this->persist($group, $key, $value, $type);
        $this->flush();
    }

    /**
     * Write several keys of one group atomically.
     *
     * @param  array<string, mixed>  $values  key => value
     */
    public function setMany(string $group, array $values): void
    {
        DB::transaction(function () use ($group, $values) {
            foreach ($values as $key => $value) {
                $this->persist($group, (string) $key, $value);
            }
        });

        $this->flush();
    }

    /**
     * All values of a group, schema defaults merged with stored values.
     * Secrets are returned decrypted: for internal service use only, never render them.
     *
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $this->assertSegment($group);

        $values = [];
        foreach (SettingSchema::hasGroup($group) ? SettingSchema::fields($group) : [] as $key => $field) {
            $values[$key] = $field['default'];
        }

        foreach ($this->all() as $fullKey => $row) {
            [$rowGroup, $rowKey] = explode('.', $fullKey, 2);
            if ($rowGroup === $group) {
                $values[$rowKey] = $this->decode($row['value'], $row['type'], $row['encrypted']);
            }
        }

        return $values;
    }

    /** Delete one stored setting ("group.key"); later reads fall back to defaults. */
    public function forget(string $key): void
    {
        [$group, $name] = $this->split($key);

        Setting::query()->where('group', $group)->where('key', $name)->delete();
        $this->flush();
    }

    /**
     * Persist a validated admin settings form for one group.
     *
     * - bool keys: missing input means false
     * - secret keys: empty input keeps the old value; `clear` removes it
     * - file keys: an upload replaces (and deletes) the old file; `clear` removes it
     * - other keys: written as given (null allowed); keys absent from $validated are untouched
     *
     * @param  array<string, mixed>  $validated
     * @param  list<string>  $clear  secret/file keys the admin asked to clear
     */
    public function saveGroupForm(string $group, array $validated, array $clear = []): void
    {
        $values = [];
        $oldFiles = [];
        $newMedia = [];

        try {
            foreach (SettingSchema::fields($group) as $key => $field) {
                switch ($field['type']) {
                    case 'bool':
                        $values[$key] = filter_var($validated[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
                        break;

                    case 'secret':
                        if (in_array($key, $clear, true)) {
                            $values[$key] = null;
                        } elseif (isset($validated[$key]) && $validated[$key] !== '') {
                            $values[$key] = (string) $validated[$key];
                        }
                        break;

                    case 'file':
                        $upload = $validated[$key] ?? null;
                        $setting = null;
                        if ($upload instanceof UploadedFile || in_array($key, $clear, true)) {
                            $setting = Setting::query()->where('group', $group)->where('key', $key)->first();
                        }

                        if ($upload instanceof UploadedFile) {
                            $setting ??= Setting::query()->firstOrCreate(
                                ['group' => $group, 'key' => $key],
                                ['value' => null, 'type' => 'file', 'is_encrypted' => false],
                            );

                            $oldFiles[] = [
                                'media' => $setting->getMedia($setting->fileCollectionName()),
                                'path' => $this->get("{$group}.{$key}"),
                            ];
                            $newMedia[] = $setting->addMedia($upload)->toMediaCollection($setting->fileCollectionName());
                            $values[$key] = null;
                        } elseif (in_array($key, $clear, true)) {
                            $oldFiles[] = [
                                'media' => $setting?->getMedia($setting->fileCollectionName()) ?? collect(),
                                'path' => $this->get("{$group}.{$key}"),
                            ];
                            $values[$key] = null;
                        }
                        break;

                    default:
                        if (array_key_exists($key, $validated)) {
                            $value = $validated[$key];
                            $values[$key] = is_string($value) && trim($value) === '' ? null : $value;
                        }
                }
            }

            $this->setMany($group, $values);
        } catch (Throwable $e) {
            foreach ($newMedia as $media) {
                $media->delete();
            }

            throw $e;
        }

        foreach ($oldFiles as $oldFile) {
            foreach ($oldFile['media'] as $media) {
                $media->delete();
            }

            $this->deleteLegacyFile($oldFile['path']);
        }
    }

    /**
     * Public URL of a file setting, or null.
     */
    public function fileUrl(string $key): ?string
    {
        [$group, $name] = $this->split($key);
        if (SettingSchema::typeFor($group, $name) !== 'file') {
            return null;
        }

        $row = $this->all()["{$group}.{$name}"] ?? null;
        if ($row === null) {
            return null;
        }

        $setting = Setting::query()->where('group', $group)->where('key', $name)->first();
        $media = $setting?->getFirstMedia($setting->fileCollectionName());
        if ($media instanceof Media) {
            return $media->getUrl();
        }

        $path = $this->decode($row['value'], $row['type'], $row['encrypted']);

        if (! is_string($path) || $path === '') {
            return null;
        }

        // Legacy local files use our route so they work without the public/storage symlink.
        // New uploads return Media Library's URL above.
        if (config('filesystems.disks.'.self::FILE_DISK.'.driver') === 'local') {
            return route('settings.file', ['path' => ltrim($path, '/')]);
        }

        return Storage::disk(self::FILE_DISK)->url($path);
    }

    private function deleteLegacyFile(mixed $path): void
    {
        if (! is_string($path)
            || ! str_starts_with($path, self::FILE_DIRECTORY.'/')
            || str_contains($path, '..')) {
            return;
        }

        Storage::disk(self::FILE_DISK)->delete($path);
    }

    /**
     * Settings that are safe to expose to the storefront / public API. Never contains secrets.
     *
     * @return array<string, mixed>
     */
    public function publicSettings(): array
    {
        $general = $this->group('general');
        $checkout = $this->group('checkout');
        $delivery = $this->group('delivery');

        return [
            'store' => [
                'name' => $general['store_name'],
                'logo_url' => $this->fileUrl('general.logo'),
                'favicon_url' => $this->fileUrl('general.favicon'),
                'phone' => $general['phone'],
                'email' => $general['email'],
                'address' => $general['address'],
                'site_status' => $general['site_status'],
            ],
            // Bangla i18n: the default language and the switchable ones (API clients send Accept-Language).
            'locale' => [
                'default' => Localization::isSupported($general['default_locale'] ?? null) ? $general['default_locale'] : 'en',
                'current' => app()->getLocale(),
                'supported' => config('app.supported_locales', ['en' => 'English']),
            ],
            'currency' => [
                'code' => 'BDT',
                'symbol' => $general['currency_symbol'],
            ],
            'social' => [
                'facebook' => $general['facebook'],
                'instagram' => $general['instagram'],
                'youtube' => $general['youtube'],
                'tiktok' => $general['tiktok'],
            ],
            'hero' => [
                'title' => $general['hero_title'],
                'subtitle' => $general['hero_subtitle'],
                'image_url' => $this->fileUrl('general.hero_image'),
            ],
            'announcement_text' => $general['announcement_text'],
            'checkout' => [
                'guest_checkout_enabled' => (bool) $checkout['guest_checkout_enabled'],
                'registration_enabled' => (bool) $checkout['registration_enabled'],
            ],
            // Payment availability is refined by the Payment module (gateway configured); for now the flags.
            'payment_methods' => [
                'cod_enabled' => (bool) $checkout['cod_enabled'],
                'online_payment_enabled' => (bool) $checkout['online_payment_enabled'],
            ],
            'delivery' => [
                'default_fee' => $delivery['default_fee'],
                'location_based_enabled' => (bool) $delivery['location_based_enabled'],
                'inside_dhaka_fee' => $delivery['inside_dhaka_fee'],
                'outside_dhaka_fee' => $delivery['outside_dhaka_fee'],
                'free_delivery_threshold' => $delivery['free_delivery_threshold'],
                'instructions' => $delivery['instructions'],
            ],
        ];
    }

    /** Drop the in-memory copy and the shared cache. */
    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);

        // If we are inside a transaction, a concurrent reader could re-cache stale rows
        // before commit; forget again once the transaction commits.
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(fn () => Cache::forget(self::CACHE_KEY));
        }
    }

    /**
     * Raw rows keyed "group.key". Returns [] (uncached) when the table is unavailable,
     * e.g. before migrations have run.
     *
     * @return array<string, array{type: string, value: string|null, encrypted: bool}>
     */
    private function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            return $this->loaded = Cache::rememberForever(self::CACHE_KEY, function () {
                $rows = [];
                foreach (Setting::query()->get(['group', 'key', 'value', 'type', 'is_encrypted']) as $setting) {
                    $rows["{$setting->group}.{$setting->key}"] = [
                        'type' => $setting->type,
                        'value' => $setting->getRawOriginal('value'),
                        'encrypted' => (bool) $setting->is_encrypted,
                    ];
                }

                return $rows;
            });
        } catch (Throwable $e) {
            // Table or cache store not ready (fresh install, mid-migration). Do not memoise.
            return [];
        }
    }

    private function persist(string $group, string $key, mixed $value, ?string $type = null): void
    {
        $this->assertSegment($group);
        $this->assertSegment($key);

        $type ??= SettingSchema::typeFor($group, $key) ?? 'string';
        if (! in_array($type, SettingSchema::TYPES, true)) {
            throw new InvalidArgumentException("Unknown setting type [{$type}].");
        }

        $encrypted = $type === 'secret';
        $raw = $this->encode($value, $type);

        Setting::query()->updateOrCreate(
            ['group' => $group, 'key' => $key],
            [
                'value' => $raw !== null && $encrypted ? Crypt::encryptString($raw) : $raw,
                'type' => $type,
                'is_encrypted' => $encrypted,
            ],
        );
    }

    /** PHP value -> stored string (before encryption). */
    private function encode(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'int' => (string) $this->toInt($value),
            'decimal' => $value === '' ? null : Money::of(is_string($value) ? trim($value) : $value)->toDecimal(),
            'json' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            default => is_scalar($value) || $value instanceof \Stringable
                ? (string) $value
                : throw new InvalidArgumentException("A [{$type}] setting must be a string."),
        };
    }

    /** Stored string -> PHP value. */
    private function decode(?string $raw, string $type, bool $encrypted): mixed
    {
        if ($raw === null) {
            return null;
        }

        if ($encrypted) {
            try {
                $raw = Crypt::decryptString($raw);
            } catch (DecryptException $e) {
                // APP_KEY rotated or value tampered with: treat as not configured, never leak.
                Log::warning('A stored secret setting could not be decrypted.');

                return null;
            }
        }

        return match ($type) {
            'bool' => $raw === '1',
            'int' => (int) $raw,
            'decimal' => $raw === '' ? null : Money::of($raw)->toDecimal(),
            'json' => json_decode($raw, true),
            default => $raw,
        };
    }

    private function toInt(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && preg_match('/^\s*-?\d+\s*$/', $value)) {
            return (int) $value;
        }

        if (is_bool($value)) {
            return (int) $value;
        }

        throw new InvalidArgumentException('An int setting must be an integer or an integer string.');
    }

    /** @return array{0: string, 1: string} */
    private function split(string $key): array
    {
        $parts = explode('.', $key, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new InvalidArgumentException("Setting keys must look like \"group.key\", got [{$key}].");
        }

        return $parts;
    }

    private function assertSegment(string $segment): void
    {
        if (! preg_match('/^[a-z][a-z0-9_]{0,99}$/', $segment)) {
            throw new InvalidArgumentException("Invalid setting group or key [{$segment}].");
        }
    }
}
