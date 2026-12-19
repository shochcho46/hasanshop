<?php

namespace App\Http\Controllers\Concerns;

use App\Jobs\SendSmsJob;
use App\Mail\ForgetPassMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;

/**
 * OTP-based password reset shared by the customer (web) and admin flows.
 *
 * The account being reset is tracked only in the server-side session, never in request input:
 *  - "password_reset_pending" = {guard, id}: account found, OTP may be sent / verified
 *  - "password_reset"         = {guard, user_id, expires}: OTP verified, one-time short-lived permission
 *    to set a new password.
 */
trait HandlesOtpPasswordReset
{
    protected function beginPasswordReset(Model $account, string $guard): void
    {
        session()->forget('password_reset');
        session()->put('password_reset_pending', ['guard' => $guard, 'id' => $account->getKey()]);
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function pendingResetAccount(string $guard, string $modelClass): ?Model
    {
        $pending = session('password_reset_pending');

        if (! is_array($pending) || ($pending['guard'] ?? null) !== $guard || empty($pending['id'])) {
            return null;
        }

        return $modelClass::query()->find($pending['id']);
    }

    /**
     * Issue an OTP and deliver it by email (preferred) or SMS.
     *
     * @return 'sent'|'limit'|'no_channel'
     */
    protected function deliverResetOtp(Model $account): string
    {
        if (blank($account->email) && blank(validationMobileNumber($account->phone))) {
            return 'no_channel';
        }

        $code = issueOtp($account);

        if ($code === null) {
            return 'limit';
        }

        // The code goes out in the language the visitor is using right now (English or Bangla).
        $locale = app()->getLocale();
        $text = __('admin::mail.reset_code', ['code' => $code], $locale);

        if (filled($account->email)) {
            Mail::to($account->email)->locale($locale)->queue(new ForgetPassMail($account->name, $text));
        } else {
            SendSmsJob::dispatch(validationMobileNumber($account->phone), config('app.name').': '.$text);
        }

        return 'sent';
    }

    protected function grantPasswordReset(Model $account, string $guard): void
    {
        session()->forget('password_reset_pending');
        session()->put('password_reset', [
            'guard' => $guard,
            'user_id' => $account->getKey(),
            'expires' => now()->addMinutes((int) config('auth.otp.reset_window_minutes', 10))->getTimestamp(),
        ]);
        session()->regenerate();
    }

    /**
     * The account allowed to set a new password (OTP verified, not expired, same guard), or null.
     *
     * @param  class-string<Model>  $modelClass
     */
    protected function passwordResetAccount(string $guard, string $modelClass): ?Model
    {
        $reset = session('password_reset');

        if (! is_array($reset) || ($reset['guard'] ?? null) !== $guard || empty($reset['user_id'])) {
            return null;
        }

        if ((int) ($reset['expires'] ?? 0) < now()->getTimestamp()) {
            session()->forget('password_reset');

            return null;
        }

        return $modelClass::query()->find($reset['user_id']);
    }

    protected function finishPasswordReset(): void
    {
        session()->forget(['password_reset', 'password_reset_pending']);
    }

    protected function toast(string $message, string $type = 'success'): array
    {
        return ['message' => $message, 'alert-type' => $type];
    }

    /** Flash a toast for the current request (used when rendering a view instead of redirecting). */
    protected function toastNow(string $message, string $type = 'success'): void
    {
        session()->now('message', $message);
        session()->now('alert-type', $type);
    }
}
