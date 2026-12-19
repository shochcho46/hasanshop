<?php

namespace Modules\User\Services;

use App\Jobs\SendSmsJob;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\User\Support\PhoneNormalizer;

/**
 * Proves that a customer owns a mobile number with a 6-digit SMS OTP (the hashed, expiring,
 * attempt-limited OTP helpers from phase 00). A successful check sets users.phone_verified_at.
 *
 * Changing the phone uses the same flow: the code goes to the NEW number, and the number on the
 * account only changes once that code is confirmed. The pending number lives in the session.
 */
class PhoneVerificationService
{
    public const SESSION_KEY = 'phone_verification';

    /**
     * Send a code to the account's phone, or to $newPhone when the customer is changing it.
     *
     * @return 'sent'|'limit'|'invalid'|'taken'|'already_verified'
     */
    public function sendCode(User $user, ?string $newPhone = null): string
    {
        $target = $newPhone !== null && trim($newPhone) !== ''
            ? PhoneNormalizer::normalize($newPhone)
            : PhoneNormalizer::normalize($user->phone);

        if ($target === null) {
            return 'invalid';
        }

        $isChange = $target !== PhoneNormalizer::normalize($user->phone);

        if (! $isChange && $user->phone_verified_at !== null) {
            return 'already_verified';
        }

        if ($isChange && User::query()->where('phone', $target)->whereKeyNot($user->getKey())->exists()) {
            return 'taken';
        }

        $code = issueOtp($user);

        if ($code === null) {
            return 'limit';
        }

        session()->put(self::SESSION_KEY, ['user_id' => $user->getKey(), 'phone' => $target]);

        SendSmsJob::dispatch($target, __('user::account.sms.verification_code', ['app' => config('app.name'), 'code' => $code]));

        return 'sent';
    }

    /** The number the last code was sent to in this session, or null. */
    public function pendingPhone(User $user): ?string
    {
        $pending = session(self::SESSION_KEY);

        if (! is_array($pending) || (int) ($pending['user_id'] ?? 0) !== (int) $user->getKey()) {
            return null;
        }

        return $pending['phone'] ?? null;
    }

    /**
     * @return 'verified'|'invalid_code'|'no_pending'|'taken'
     */
    public function confirm(User $user, string $code): string
    {
        $phone = $this->pendingPhone($user);

        if ($phone === null) {
            return 'no_pending';
        }

        if (! verifyOtp($user, $code)) {
            return 'invalid_code';
        }

        return DB::transaction(function () use ($user, $phone) {
            if (User::query()->where('phone', $phone)->whereKeyNot($user->getKey())->lockForUpdate()->exists()) {
                session()->forget(self::SESSION_KEY);

                return 'taken';
            }

            $user->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();
            session()->forget(self::SESSION_KEY);

            return 'verified';
        });
    }
}
