<?php

namespace Modules\Courier\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Courier\Database\Factories\CourierShipmentFactory;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Support\CourierStatus;
use Modules\Order\Models\Order;

/**
 * One courier booking for an order (unique per order and provider). Written by ShipmentService only.
 *
 * @property int $id
 * @property int $order_id
 * @property string $provider
 * @property ?int $courier_account_id
 * @property ?string $consignment_id
 * @property ?string $tracking_code
 * @property string $invoice
 * @property ShipmentStatus $status
 * @property ?string $courier_status
 * @property string $cod_amount
 * @property ?array $request_payload
 * @property ?array $response_payload
 * @property ?string $last_error
 * @property int $attempts
 * @property ?Carbon $booked_at
 * @property ?Carbon $last_synced_at
 * @property ?Carbon $delivered_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class CourierShipment extends Model
{
    use HasFactory;

    public const STEADFAST = 'steadfast';

    protected $fillable = [
        'order_id', 'provider', 'courier_account_id', 'consignment_id', 'tracking_code', 'invoice',
        'status', 'courier_status', 'cod_amount',
        'request_payload', 'response_payload', 'last_error', 'attempts',
        'booked_at', 'last_synced_at', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'courier_account_id' => 'integer',
            'status' => ShipmentStatus::class,
            'cod_amount' => 'decimal:2',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'attempts' => 'integer',
            'booked_at' => 'datetime',
            'last_synced_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function newFactory(): CourierShipmentFactory
    {
        return CourierShipmentFactory::new();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CourierAccount::class, 'courier_account_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(CourierStatusLog::class, 'shipment_id')->latest('created_at')->latest('id');
    }

    public function scopeProvider(Builder $query, string $provider): Builder
    {
        return $query->where('provider', $provider);
    }

    /**
     * Shipments the scheduled sync should poll: booked (or entered by hand) with a consignment id,
     * the courier status not final, and not synced within the given minutes.
     */
    public function scopeDueForSync(Builder $query, int $minutes = 25): Builder
    {
        $cutoff = now()->subMinutes($minutes);

        return $query
            ->whereIn('status', [ShipmentStatus::Booked->value, ShipmentStatus::Manual->value])
            ->whereNotNull('consignment_id')
            ->where(fn (Builder $q) => $q->whereNull('courier_status')->orWhereNotIn('courier_status', CourierStatus::FINAL))
            ->where('updated_at', '<=', $cutoff)
            ->where(fn (Builder $q) => $q->whereNull('last_synced_at')->orWhere('last_synced_at', '<=', $cutoff));
    }

    public function trackingUrl(): ?string
    {
        if ($this->tracking_code === null || $this->tracking_code === '') {
            return null;
        }

        return match ($this->provider) {
            self::STEADFAST => 'https://steadfast.com.bd/t/'.rawurlencode($this->tracking_code),
            default => null,
        };
    }

    public function providerLabel(): string
    {
        return match ($this->provider) {
            self::STEADFAST => 'Steadfast',
            default => ucfirst($this->provider),
        };
    }

    public function courierStatusLabel(): string
    {
        return CourierStatus::label($this->courier_status);
    }

    public function isCourierFinal(): bool
    {
        return CourierStatus::isFinal($this->courier_status);
    }

    /** A booking row younger than the given seconds: another request is still talking to the courier. */
    public function isBookingInProgress(int $seconds = 120): bool
    {
        return $this->status === ShipmentStatus::Booking
            && $this->updated_at !== null
            && $this->updated_at->gt(now()->subSeconds($seconds));
    }
}
