<?php

namespace Modules\Order\Models;

use App\Models\Admin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Internal (admin-only) note on an order. Append-only.
 *
 * @property int $id
 * @property int $order_id
 * @property ?int $admin_id
 * @property string $body
 * @property Carbon $created_at
 */
class OrderNote extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['order_id', 'admin_id', 'body'];

    protected function casts(): array
    {
        return [
            'order_id' => 'integer',
            'admin_id' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
