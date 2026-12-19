<?php

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Order\Enums\OrderStatus;

/**
 * Append-only audit row written by OrderStateMachine / OrderService inside the same transaction as the
 * change. from_status = to_status marks a non-status change (meta.type, e.g. fee_change).
 *
 * @property int $id
 * @property int $order_id
 * @property ?OrderStatus $from_status
 * @property OrderStatus $to_status
 * @property string $changed_by_type
 * @property ?int $changed_by_id
 * @property ?string $note
 * @property ?array $meta
 * @property Carbon $created_at
 */
class OrderStatusHistory extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['order_id', 'from_status', 'to_status', 'changed_by_type', 'changed_by_id', 'note', 'meta', 'created_at'];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'changed_by_id' => 'integer',
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** True for rows that record a real status change (not a fee change or other annotation). */
    public function isStatusChange(): bool
    {
        return $this->from_status !== $this->to_status;
    }

    public function type(): string
    {
        return (string) ($this->meta['type'] ?? 'status_change');
    }
}
