<?php

namespace Modules\User\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\User\Support\PhoneNormalizer;

/**
 * Customer account writes (registration, profile, password). Controllers stay thin.
 */
class CustomerService
{
    public static function registrationEnabled(): bool
    {
        return function_exists('setting') ? (bool) setting('checkout.registration_enabled', true) : true;
    }

    /**
     * Create a customer from validated data. The phone is stored normalised and NOT verified:
     * guest orders are never attached here (see GuestOrderClaimService).
     *
     * @param  array{name:string, phone:string, email?:?string, password:string}  $data
     */
    public function register(array $data): User
    {
        return DB::transaction(fn () => User::create([
            'name' => trim($data['name']),
            'phone' => PhoneNormalizer::normalize($data['phone']),
            'email' => filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null,
            'password' => $data['password'],
            'status' => 1,
        ]));
    }

    /** Look a customer up by email or mobile number (any accepted format). */
    public function findByIdentifier(?string $identifier): ?User
    {
        $identifier = trim((string) $identifier);

        if ($identifier === '') {
            return null;
        }

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return User::query()->where('email', mb_strtolower($identifier))->first()
                ?? User::query()->where('email', $identifier)->first();
        }

        $phone = PhoneNormalizer::normalize($identifier);

        return $phone ? User::query()->where('phone', $phone)->first() : null;
    }

    /**
     * Credentials check used by the web login. Returns the user only when the password matches.
     * Callers must still check isActive().
     */
    public function attempt(string $identifier, string $password): ?User
    {
        $user = $this->findByIdentifier($identifier);

        if (! $user || ! $user->password || ! Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    /**
     * Name and email only. The phone changes through PhoneVerificationService (OTP to the new number).
     *
     * @param  array{name:string, email?:?string}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $email = filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null;

        if ($email !== $user->email) {
            $user->email_verified_at = null;
        }

        $user->name = trim($data['name']);
        $user->email = $email;
        $user->save();

        return $user;
    }

    /** Sets a new password and revokes the customer's API tokens. */
    public function changePassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword) {
            $user->password = $newPassword;
            $user->save();

            $user->tokens()->where('revoked', false)->update(['revoked' => true]);
        });
    }
}
