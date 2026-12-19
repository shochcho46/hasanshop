<?php

namespace Modules\User\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\User\Database\Factories\CustomerAddressFactory;

/**
 * A saved delivery address of a customer. Writes go through Modules\User\Services\AddressService,
 * which keeps at most one default address per user.
 *
 * @property int $id
 * @property int $user_id
 * @property string $label
 * @property string $recipient_name
 * @property string $phone
 * @property string $address_line
 * @property string|null $area
 * @property string|null $city
 * @property string|null $zone
 * @property bool $is_default
 */
class CustomerAddress extends Model
{
    use HasFactory;

    public const ZONE_INSIDE_DHAKA = 'inside_dhaka';

    public const ZONE_OUTSIDE_DHAKA = 'outside_dhaka';

    public const ZONES = [
        self::ZONE_INSIDE_DHAKA => 'Inside Dhaka',
        self::ZONE_OUTSIDE_DHAKA => 'Outside Dhaka',
    ];

    public const LABELS = ['Home', 'Office', 'Other'];

    protected $table = 'customer_addresses';

    protected $fillable = [
        'label',
        'recipient_name',
        'phone',
        'address_line',
        'area',
        'city',
        'zone',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'is_default' => 'boolean',
        ];
    }

    protected static function newFactory(): CustomerAddressFactory
    {
        return CustomerAddressFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeOwnedBy(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->getKey());
    }

    /** Display name of the delivery zone in the current language (the stored value stays the key). */
    public function zoneLabel(): ?string
    {
        if (! $this->zone) {
            return null;
        }

        return isset(self::ZONES[$this->zone]) ? __('user::account.addresses.zones.'.$this->zone) : $this->zone;
    }

    /** Display text of the label (Home / Office / Other) in the current language; custom labels are shown as stored. */
    public function labelText(): string
    {
        return self::labelName((string) $this->label);
    }

    public static function labelName(string $label): string
    {
        return in_array($label, self::LABELS, true) ? __('user::account.addresses.labels.'.$label) : $label;
    }

    /** One-line address for lists and checkout prefill. */
    public function fullAddress(): string
    {
        return collect([$this->address_line, $this->area, $this->city])->filter()->implode(', ');
    }
}
