<?php

namespace Modules\Courier\Services;

use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
use Modules\Courier\Contracts\CourierProvider;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Steadfast\SteadfastProvider;

/**
 * Resolves courier providers.
 *
 * - Drivers: courier companies the code supports (Steadfast today; add Pathao/RedX by registering a
 *   driver in DRIVERS and implementing CourierProvider + the capability interfaces it supports).
 * - Accounts: saved rows in courier_accounts, each with its own keys. provider($driver) uses the
 *   default active account of that driver, or falls back to the legacy Settings credentials when the
 *   driver has no saved account yet (so nothing breaks before accounts are set up).
 */
class CourierManager
{
    /** @var array<string, string> driver id => label */
    public const DRIVERS = [
        CourierAccount::DRIVER_STEADFAST => 'Steadfast',
    ];

    /** @var array<string, CourierProvider> legacy (Settings-based) providers */
    private array $providers = [];

    /** @var array<string, CourierAccount|null> memoised default account per driver */
    private array $defaults = [];

    private ?bool $accountsTable = null;

    public function __construct(SteadfastProvider $steadfast)
    {
        $this->register($steadfast);
    }

    public function register(CourierProvider $provider): void
    {
        $this->providers[$provider->id()] = $provider;
    }

    /** The provider for a driver: its default saved account, else the legacy Settings credentials. */
    public function provider(?string $id = null): CourierProvider
    {
        $id ??= $this->defaultId();

        if (! isset($this->providers[$id])) {
            throw new InvalidArgumentException("Unknown courier provider [{$id}].");
        }

        $account = $this->defaultAccount($id);

        return $account !== null ? $this->forAccount($account) : $this->providers[$id];
    }

    /** A provider that books and reads with this account's own keys. */
    public function forAccount(CourierAccount $account): CourierProvider
    {
        if ($account->isLegacy()) {
            return $this->providers[$account->driver] ?? throw new InvalidArgumentException("Unknown courier driver [{$account->driver}].");
        }

        return match ($account->driver) {
            CourierAccount::DRIVER_STEADFAST => new SteadfastProvider(null, $account),
            default => throw new InvalidArgumentException("Unknown courier driver [{$account->driver}]."),
        };
    }

    /** The provider a shipment was booked with (its account; else the driver's current default). */
    public function forShipment(CourierShipment $shipment): CourierProvider
    {
        $account = $shipment->courier_account_id !== null && $this->accountsAvailable()
            ? CourierAccount::query()->find($shipment->courier_account_id)
            : null;

        return $account !== null ? $this->forAccount($account) : $this->provider($shipment->provider);
    }

    public function has(string $id): bool
    {
        return isset($this->providers[$id]);
    }

    public function defaultId(): string
    {
        $default = $this->accountsAvailable()
            ? CourierAccount::query()->active()->where('is_default', true)->value('driver')
            : null;

        return is_string($default) && isset($this->providers[$default]) ? $default : CourierAccount::DRIVER_STEADFAST;
    }

    /** @return array<string, CourierProvider> */
    public function all(): array
    {
        return $this->providers;
    }

    /** The default active saved account for a driver (or for the default driver), or null. */
    public function defaultAccount(?string $driver = null): ?CourierAccount
    {
        $driver ??= $this->defaultId();

        if (! $this->accountsAvailable()) {
            return null;
        }

        if (! array_key_exists($driver, $this->defaults)) {
            $this->defaults[$driver] = CourierAccount::query()->active()->driver($driver)
                ->orderByDesc('is_default')->orderBy('id')->first();
        }

        return $this->defaults[$driver];
    }

    /**
     * The account an admin tool works with: the requested saved account, else the default one, else an
     * unsaved account standing for the legacy Settings credentials.
     */
    public function resolveAccount(?int $id = null, ?string $driver = null): CourierAccount
    {
        if ($id !== null && $this->accountsAvailable() && ($account = CourierAccount::query()->find($id)) !== null) {
            return $account;
        }

        return $this->defaultAccount($driver) ?? $this->legacyAccount($driver ?? CourierAccount::DRIVER_STEADFAST);
    }

    /** An unsaved account for the Settings → Courier credentials. */
    public function legacyAccount(string $driver = CourierAccount::DRIVER_STEADFAST): CourierAccount
    {
        return new CourierAccount([
            'driver' => $driver,
            'name' => (self::DRIVERS[$driver] ?? ucfirst($driver)).' ('.__('courier::accounts.legacy_name').')',
            'is_active' => (bool) setting('courier.'.$driver.'_enabled', false),
        ]);
    }

    /** Enabled in Settings and all credentials saved. */
    public function isReady(?string $id = null): bool
    {
        $provider = $this->provider($id);

        return $provider->isEnabled() && $provider->isConfigured();
    }

    /** False until the courier_accounts migration has run (the legacy Settings credentials keep working). */
    public function accountsAvailable(): bool
    {
        return $this->accountsTable ??= Schema::hasTable('courier_accounts');
    }

    /** Forget memoised accounts (after an account is saved). */
    public function flush(): void
    {
        $this->defaults = [];
    }
}
