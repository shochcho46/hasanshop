<?php

namespace Modules\Courier\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Courier\Contracts\Capabilities\HasBalance;
use Modules\Courier\Contracts\Capabilities\Lookups;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Support\CourierStatus;

/**
 * All writes to courier_accounts. Secrets: an empty input keeps the saved value; values are encrypted
 * by the model casts and never returned to forms.
 */
class CourierAccountService
{
    public const SECRET_FIELDS = ['api_key', 'secret_key'];

    public function __construct(private readonly CourierManager $couriers) {}

    /** @param  array<string, mixed>  $data  validated (StoreCourierAccountRequest) */
    public function create(array $data): CourierAccount
    {
        $account = DB::transaction(function () use ($data) {
            $account = new CourierAccount(['driver' => $data['driver']]);
            $this->fill($account, $data);
            $account->webhook_token = filled($data['webhook_token'] ?? null) ? trim((string) $data['webhook_token']) : $this->newToken();

            // The first account of all becomes the default.
            if (! CourierAccount::query()->where('is_default', true)->exists()) {
                $account->is_default = true;
                $account->is_active = true;
            }

            $account->save();

            if ($account->is_default) {
                $this->clearOtherDefaults($account);
            }

            return $account;
        });

        $this->couriers->flush();

        return $account;
    }

    /** @param  array<string, mixed>  $data  validated (UpdateCourierAccountRequest) */
    public function update(CourierAccount $account, array $data): CourierAccount
    {
        DB::transaction(function () use ($account, $data) {
            $this->fill($account, $data);

            if (filled($data['webhook_token'] ?? null)) {
                $account->webhook_token = trim((string) $data['webhook_token']);
            }

            // The default account cannot be switched off; make another one the default first.
            if ($account->is_default) {
                $account->is_active = true;
            }

            $account->save();

            if ($account->is_default) {
                $this->clearOtherDefaults($account);
            }
        });

        $this->couriers->flush();

        return $account->refresh();
    }

    public function makeDefault(CourierAccount $account): CourierAccount
    {
        DB::transaction(function () use ($account) {
            $account->forceFill(['is_default' => true, 'is_active' => true])->save();
            $this->clearOtherDefaults($account);
        });

        $this->couriers->flush();

        return $account->refresh();
    }

    /**
     * Delete an account. Refused while it still has parcels on the road (booking, or booked and not
     * final); older shipments keep their history and fall back to the default account for syncing.
     *
     * @throws CourierException
     */
    public function delete(CourierAccount $account): void
    {
        $open = CourierShipment::query()
            ->where('courier_account_id', $account->id)
            ->where(function ($q) {
                $q->where('status', ShipmentStatus::Booking->value)
                    ->orWhere(fn ($q) => $q->whereIn('status', [ShipmentStatus::Booked->value, ShipmentStatus::Manual->value])
                        ->where(fn ($q) => $q->whereNull('courier_status')->orWhereNotIn('courier_status', CourierStatus::FINAL)));
            })
            ->count();

        if ($open > 0) {
            throw new CourierException(trans_choice('courier::accounts.errors.has_open_shipments', $open, ['count' => $open]), 422);
        }

        DB::transaction(function () use ($account) {
            CourierShipment::query()->where('courier_account_id', $account->id)->update(['courier_account_id' => null]);
            $wasDefault = $account->is_default;
            $account->delete();

            if ($wasDefault) {
                CourierAccount::query()->active()->orderBy('id')->first()?->forceFill(['is_default' => true])->save();
            }
        });

        $this->couriers->flush();
    }

    public function regenerateWebhookToken(CourierAccount $account): string
    {
        $token = $this->newToken();
        $account->forceFill(['webhook_token' => $token])->save();

        return $token;
    }

    /**
     * Save the Settings → Courier (Steadfast) credentials as a real account. Returns null when nothing
     * is configured there, or the existing account when those keys were imported before.
     */
    public function importFromSettings(): ?CourierAccount
    {
        $apiKey = $this->settingString('courier.steadfast_api_key');
        $secretKey = $this->settingString('courier.steadfast_secret_key');

        if ($apiKey === null || $secretKey === null) {
            return null;
        }

        foreach (CourierAccount::query()->driver(CourierAccount::DRIVER_STEADFAST)->get() as $existing) {
            if (hash_equals((string) $existing->credential('api_key'), $apiKey)) {
                return $existing;
            }
        }

        return $this->create([
            'driver' => CourierAccount::DRIVER_STEADFAST,
            'name' => 'Steadfast',
            'api_key' => $apiKey,
            'secret_key' => $secretKey,
            'base_url' => $this->settingString('courier.steadfast_base_url'),
            'webhook_token' => $this->settingString('courier.webhook_token'),
            'is_active' => true,
            'pickup_name' => $this->settingString('courier.pickup_name'),
            'pickup_phone' => $this->settingString('courier.pickup_phone'),
            'pickup_address' => $this->settingString('courier.pickup_address'),
        ]);
    }

    /** The active account whose webhook token matches (constant-time comparison), or null. */
    public function forWebhookToken(?string $token, string $driver = CourierAccount::DRIVER_STEADFAST): ?CourierAccount
    {
        if (! is_string($token) || $token === '' || ! $this->couriers->accountsAvailable()) {
            return null;
        }

        foreach (CourierAccount::query()->active()->driver($driver)->get() as $account) {
            $expected = $account->webhook_token;

            if (is_string($expected) && $expected !== '' && hash_equals($expected, $token)) {
                return $account;
            }
        }

        return null;
    }

    /**
     * Ping (no keys), then the balance (keys).
     *
     * @return array{reachable: bool, connected: bool, balance: ?string, error: ?string}
     */
    public function test(CourierAccount $account): array
    {
        $provider = $this->couriers->forAccount($account);
        $reachable = $provider instanceof Lookups ? $provider->ping()->ok : true;

        if (! $provider->isConfigured()) {
            return ['reachable' => $reachable, 'connected' => false, 'balance' => null, 'error' => __('courier::courier.errors.not_configured_api')];
        }

        if ($provider instanceof HasBalance) {
            $reply = $provider->balanceReply();
            $balance = $reply->get('current_balance');

            return [
                'reachable' => $reachable,
                'connected' => $reply->ok,
                'balance' => is_numeric($balance) ? (string) $balance : null,
                'error' => $reply->ok ? null : $reply->error,
            ];
        }

        $connected = $provider->testConnection();

        return ['reachable' => $reachable, 'connected' => $connected, 'balance' => null, 'error' => $connected ? null : __('courier::courier.errors.credentials_rejected')];
    }

    /** @param  array<string, mixed>  $data */
    private function fill(CourierAccount $account, array $data): void
    {
        $credentials = $account->credentials ?? [];

        foreach (self::SECRET_FIELDS as $field) {
            if (filled($data[$field] ?? null)) {
                $credentials[$field] = trim((string) $data[$field]);
            }
        }

        $account->fill([
            'name' => trim((string) ($data['name'] ?? $account->name)),
            'credentials' => $credentials,
            'base_url' => filled($data['base_url'] ?? null) ? rtrim(trim((string) $data['base_url']), '/') : null,
            'is_active' => (bool) ($data['is_active'] ?? $account->is_active),
            'settings' => array_filter([
                'pickup_name' => $this->clean($data['pickup_name'] ?? null),
                'pickup_phone' => $this->clean($data['pickup_phone'] ?? null),
                'pickup_address' => $this->clean($data['pickup_address'] ?? null),
            ], fn ($v) => $v !== null) ?: null,
        ]);

        if (array_key_exists('is_default', $data) && $data['is_default']) {
            $account->is_default = true;
        }
    }

    private function clearOtherDefaults(CourierAccount $account): void
    {
        CourierAccount::query()->whereKeyNot($account->id)->where('is_default', true)->update(['is_default' => false]);
    }

    private function newToken(): string
    {
        return Str::random(40);
    }

    private function clean(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    private function settingString(string $key): ?string
    {
        return $this->clean(setting($key));
    }
}
