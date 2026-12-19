<?php

namespace App\Models;

use App\Support\Localization;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * Back-office user (guard "admin"). Roles and permissions use the "admin" guard.
 */
class Admin extends Authenticatable implements HasLocalePreference
{
    use HasFactory, HasRoles, Notifiable;

    protected $guard_name = 'admin';

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'otp',
        'status',
    ];

    protected $hidden = [
        'password',
        'otp',
        'remember_token',
        'otp_expires_at',
        'otp_attempts',
        'otp_sent_count',
        'otp_sent_date',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'mobile_verified_at' => 'datetime',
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

    /** Bangla i18n: notifications/mail go out in the language this account chose (null = app default). */
    public function preferredLocale(): ?string
    {
        return Localization::isSupported($this->locale) ? $this->locale : null;
    }
}
