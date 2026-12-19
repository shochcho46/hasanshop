<?php

namespace Modules\Order\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Modules\Order\Database\Factories\OrderFactory;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Enums\PaymentMethod;
use Modules\Order\Enums\PaymentStatus;
use Modules\User\Support\PhoneNormalizer;

/**
 * An order and its customer / totals snapshot. Money columns are decimal strings ("1200.00");
 * compute with App\Support\Money. Status changes go through OrderStateMachine only.
 *
 * @property int $id
 * @property string $order_number
 * @property string $tracking_token
 * @property ?string $idempotency_key
 * @property ?int $customer_id
 * @property string $customer_name
 * @property string $customer_phone
 * @property string $customer_address
 * @property ?string $delivery_zone
 * @property string $subtotal
 * @property string $discount_total
 * @property string $items_total
 * @property string $delivery_fee
 * @property string $grand_total
 * @property string $payment_method
 * @property PaymentStatus $payment_status
 * @property string $paid_amount
 * @property OrderStatus $status
 * @property ?Carbon $confirmed_at
 * @property ?Carbon $shipped_at
 * @property ?Carbon $delivered_at
 * @property ?Carbon $cancelled_at
 * @property ?Carbon $returned_at
 * @property ?Carbon $stock_restored_at
 * @property ?string $customer_note
 * @property ?string $admin_note
 */
class Order extends Model
{
    use HasFactory, SoftDeletes;

    public const ZONES = [
        'inside_dhaka' => 'Inside Dhaka',
        'outside_dhaka' => 'Outside Dhaka',
    ];

    /**
     * Status, timestamps, totals and the payment fields are written by the Order services only; they
     * are fillable so those services (and factories) can set them in one place.
     */
    protected $fillable = [
        'order_number', 'tracking_token', 'idempotency_key',
        'customer_id', 'customer_name', 'customer_phone', 'customer_address', 'delivery_zone',
        'subtotal', 'discount_total', 'items_total', 'delivery_fee', 'grand_total',
        'payment_method', 'payment_status', 'paid_amount',
        'status', 'confirmed_at', 'shipped_at', 'delivered_at', 'cancelled_at', 'returned_at', 'stock_restored_at',
        'customer_note', 'admin_note', 'ip_address', 'user_agent',
    ];

    protected $hidden = ['idempotency_key', 'ip_address', 'user_agent'];

    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'items_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'returned_at' => 'datetime',
            'stock_restored_at' => 'datetime',
        ];
    }

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at')->orderBy('id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest('created_at')->latest('id');
    }

    public function scopeOwnedBy(Builder $query, User|int $user): Builder
    {
        return $query->where('customer_id', $user instanceof User ? $user->id : $user);
    }

    public function scopeStatus(Builder $query, OrderStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof OrderStatus ? $status->value : $status);
    }

    public function isGuestOrder(): bool
    {
        return $this->customer_id === null;
    }

    public function isCod(): bool
    {
        return $this->payment_method === PaymentMethod::Cod->value;
    }

    public function paymentMethodLabel(): string
    {
        return PaymentMethod::labelFor($this->payment_method);
    }

    public function zoneLabel(): ?string
    {
        if ($this->delivery_zone === null) {
            return null;
        }

        // Bangla i18n: ZONES keeps the English labels; the display label follows the locale.
        return isset(self::ZONES[$this->delivery_zone]) ? __('order::order.zones.'.$this->delivery_zone) : $this->delivery_zone;
    }

    /** "017******78": safe to show on public tracking pages. */
    public function maskedPhone(): ?string
    {
        return PhoneNormalizer::mask($this->customer_phone);
    }

    public function trackingUrl(): string
    {
        return route('shop.track', $this->tracking_token);
    }

    public function hasRestoredStock(): bool
    {
        return $this->stock_restored_at !== null;
    }
}
