<?php

namespace Modules\Courier\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Courier\Enums\StatusLogSource;

/**
 * Append-only history of courier status checks, webhooks and manual entries. Payloads are redacted.
 *
 * @property int $id
 * @property int $shipment_id
 * @property ?string $status
 * @property ?string $message
 * @property ?array $payload
 * @property StatusLogSource $source
 * @property Carbon $created_at
 */
class CourierStatusLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['shipment_id', 'status', 'message', 'payload', 'source', 'created_at'];

    protected function casts(): array
    {
        return [
            'shipment_id' => 'integer',
            'payload' => 'array',
            'source' => StatusLogSource::class,
            'created_at' => 'datetime',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(CourierShipment::class, 'shipment_id');
    }
}
