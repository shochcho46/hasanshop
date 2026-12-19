<?php

namespace Modules\Courier\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Courier\Database\Factories\CourierAccountFactory;

/**
 * A courier account: a courier company driver (e.g. "steadfast") with its own API keys.
 * Several accounts may use the same driver (e.g. two Steadfast business profiles).
 * Written by CourierAccountService only. Secrets are encrypted and never rendered back.
 *
 * An UNSAVED instance (exists = false) stands for the legacy Settings → Courier credentials.
 *
 * @property int $id
 * @property string $driver
 * @property string $name
 * @property ?array $credentials
 * @property ?string $base_url
 * @property ?string $webhook_token
 * @property bool $is_active
 * @property bool $is_default
 * @property ?array $settings
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class CourierAccount extends Model
{
    use HasFactory;

    public const DRIVER_STEADFAST = 'steadfast';

    protected $fillable = ['driver', 'name', 'credentials', 'base_url', 'webhook_token', 'is_active', 'is_default', 'settings'];

    protected $hidden = ['credentials', 'webhook_token'];

    protected $attributes = ['is_active' => true, 'is_default' => false];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'webhook_token' => 'encrypted',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'settings' => 'array',
        ];
    }

    protected static function newFactory(): CourierAccountFactory
    {
        return CourierAccountFactory::new();
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(CourierShipment::class, 'courier_account_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeDriver(Builder $query, string $driver): Builder
    {
        return $query->where('driver', $driver);
    }

    /** A credential value (decrypted), or null when empty. */
    public function credential(string $key): ?string
    {
        $value = ($this->credentials ?? [])[$key] ?? null;

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    public function hasCredential(string $key): bool
    {
        return $this->credential($key) !== null;
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return ($this->settings ?? [])[$key] ?? $default;
    }

    /** True for the in-memory account built from the legacy Settings credentials. */
    public function isLegacy(): bool
    {
        return ! $this->exists;
    }

    public function driverLabel(): string
    {
        return match ($this->driver) {
            self::DRIVER_STEADFAST => 'Steadfast',
            default => ucfirst($this->driver),
        };
    }
}
