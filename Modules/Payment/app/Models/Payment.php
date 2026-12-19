<?php

namespace Modules\Payment\Models;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Lang;
use Modules\Order\Models\Order;
use Modules\Payment\Database\Factories\PaymentFactory;
use Modules\Payment\Enums\PaymentRecordStatus;

/**
 * One payment against an order: a COD collection (completed when recorded) or an online payment
 * (pending until the gateway verifies it). Written by PaymentService only.
 *
 * @property int $id
 * @property int $order_id
 * @property string $method
 * @property string $amount
 * @property PaymentRecordStatus $status
 * @property ?Carbon $paid_at
 * @property ?int $collected_by_admin_id
 * @property ?string $reference
 * @property ?string $note
 */
class Payment extends Model
{
    use HasFactory;

    public const METHOD_LABELS = [
        'cod' => 'Cash on delivery',
        'sslcommerz' => 'SSLCommerz',
        'manual' => 'Manual',
    ];

    protected $fillable = [
        'order_id', 'method', 'amount', 'status', 'paid_at', 'collected_by_admin_id', 'reference', 'note',
    ];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'amount' => 'decimal:2',
            'status' => PaymentRecordStatus::class,
            'paid_at' => 'datetime',
            'collected_by_admin_id' => 'integer',
        ];
    }

    protected static function newFactory(): PaymentFactory
    {
        return PaymentFactory::new();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class)->withTrashed();
    }

    public function collectedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'collected_by_admin_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class)->orderBy('id');
    }

    public function money(): Money
    {
        return Money::of($this->amount);
    }

    public function methodLabel(): string
    {
        return self::labelFor($this->method);
    }

    /** Bangla i18n: the method label in the current locale (METHOD_LABELS stays the English source). */
    public static function labelFor(string $method): string
    {
        $key = 'payment::payment.methods.'.$method;

        if (Lang::has($key)) {
            return (string) __($key);
        }

        return self::METHOD_LABELS[$method] ?? ucfirst(str_replace('_', ' ', $method));
    }

    /** @return array<string, string> method => label in the current locale */
    public static function methodLabels(): array
    {
        return collect(array_keys(self::METHOD_LABELS))->mapWithKeys(fn (string $m) => [$m => self::labelFor($m)])->all();
    }
}
