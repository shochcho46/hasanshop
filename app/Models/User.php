<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Localization;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use LogicException;
use Modules\User\Models\CustomerAddress;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Storefront customer (guard "web", API guard "api" via Passport).
 * Customers intentionally do NOT use Spatie roles; admin permissions live on App\Models\Admin.
 */
class User extends Authenticatable implements HasLocalePreference, HasMedia, OAuthenticatable
{
    use HasApiTokens, HasFactory, InteractsWithMedia, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'otp',
        'status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'otp_expires_at',
        'otp_attempts',
        'otp_sent_count',
        'otp_sent_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'otp_expires_at' => 'datetime',
            'otp_sent_date' => 'date',
            'otp_attempts' => 'integer',
            'otp_sent_count' => 'integer',
            'status' => 'integer',
            'password' => 'hashed',
        ];
    }

    public function isActive(): bool
    {
        return (int) $this->status === 1;
    }

    public function userDetail()
    {
        return $this->hasOne(UserDetail::class);
    }

    /** Saved delivery addresses (Modules\User). Write through Modules\User\Services\AddressService. */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class)->orderByDesc('is_default')->latest('id');
    }

    /** Fully-qualified Order model class, or null while the Order module is not installed. */
    public static function orderModelClass(): ?string
    {
        $class = 'Modules\\Order\\Models\\Order';

        return class_exists($class) ? $class : null;
    }

    public static function hasOrdersModule(): bool
    {
        return static::orderModelClass() !== null;
    }

    /**
     * Orders placed by this customer (orders.customer_id). Only available once the Order module exists;
     * check hasOrdersModule() first.
     */
    public function orders(): HasMany
    {
        $class = static::orderModelClass();

        if ($class === null) {
            throw new LogicException('The Order module is not installed; check User::hasOrdersModule() first.');
        }

        return $this->hasMany($class, 'customer_id');
    }

    /** Bangla i18n: notifications/mail go out in the language this account chose (null = app default). */
    public function preferredLocale(): ?string
    {
        return Localization::isSupported($this->locale) ? $this->locale : null;
    }
}
