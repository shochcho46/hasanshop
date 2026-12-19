<?php

namespace Modules\Cart\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Cart\Database\Factories\CartFactory;

/**
 * @property int $id
 * @property string $token
 * @property int|null $user_id
 * @property Carbon|null $expires_at
 */
class Cart extends Model
{
    use HasFactory;

    /** Guest carts live this long after their last change (cart:prune deletes them afterwards). */
    public const GUEST_LIFETIME_DAYS = 30;

    protected $fillable = ['token', 'user_id', 'expires_at'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    protected static function newFactory(): CartFactory
    {
        return CartFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class)->orderBy('id');
    }

    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    public function scopeGuest(Builder $query): Builder
    {
        return $query->whereNull('user_id');
    }
}
