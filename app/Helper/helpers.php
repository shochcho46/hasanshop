<?php

use App\Jobs\SendSmsJob;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Setting\Services\SettingService;
use Propaganistas\LaravelPhone\PhoneNumber;

if (! function_exists('validationError')) {
    /**
     * Flatten a validator's errors into [{field, message}] pairs (legacy format).
     */
    function validationError($validator)
    {
        $errorResponse = [];
        foreach ($validator->errors()->messages() as $field => $messages) {
            $errorResponse[] = [
                'field' => $field,
                'message' => $messages[0],
            ];
        }

        return $errorResponse;
    }
}

if (! function_exists('sendSms')) {
    /**
     * Send an SMS through the configured bulk SMS gateway.
     *
     * Returns "success", "fail", or "not_configured" (no API key set: the message is only logged).
     */
    function sendSms($mobile, $message)
    {
        $apiKey = config('services.sms.key');
        $senderId = config('services.sms.sender_id');
        $url = config('services.sms.url');

        if (blank($apiKey) || blank($senderId) || blank($url)) {
            Log::info('SMS not sent: SMS gateway is not configured.', ['to' => $mobile]);

            return 'not_configured';
        }

        try {
            $response = Http::asForm()->timeout(15)->post($url, [
                'api_key' => $apiKey,
                'senderid' => $senderId,
                'number' => $mobile,
                'message' => $message,
            ]);
        } catch (Throwable $e) {
            Log::warning('SMS gateway request failed.', ['to' => $mobile, 'error' => $e->getMessage()]);

            return 'fail';
        }

        if (! $response->successful()) {
            Log::warning('SMS gateway returned an error.', ['to' => $mobile, 'status' => $response->status()]);

            return 'fail';
        }

        return 'success';
    }
}

if (! function_exists('validationMobileNumber')) {
    /**
     * Normalise a mobile number to the national dialing format of $iso (BD: 01XXXXXXXXX).
     * Accepts "01XXXXXXXXX", "+8801XXXXXXXXX" and "8801XXXXXXXXX". Returns null when the number is invalid.
     */
    function validationMobileNumber($mobileNumber, $iso = 'BD')
    {
        $iso = $iso ?: 'BD';

        if (blank($mobileNumber)) {
            return null;
        }

        try {
            $phone = new PhoneNumber(trim((string) $mobileNumber), $iso);

            return $phone->formatForMobileDialingInCountry($iso);
        } catch (Throwable) {
            return null;
        }
    }
}

if (! function_exists('issueOtp')) {
    /**
     * Generate a new 6-digit OTP for a user/admin model, store its hash with an expiry,
     * and enforce the daily send limit. Returns the plain code, or null when the daily limit is reached.
     */
    function issueOtp(Model $model): ?string
    {
        $today = Carbon::now()->toDateString();
        $sentToday = $model->otp_sent_date && Carbon::parse($model->otp_sent_date)->toDateString() === $today
            ? (int) $model->otp_sent_count
            : 0;

        if ($sentToday >= (int) config('auth.otp.max_per_day', 10)) {
            return null;
        }

        $code = (string) random_int(100000, 999999);

        $model->forceFill([
            'otp' => Hash::make($code),
            'otp_expires_at' => Carbon::now()->addMinutes((int) config('auth.otp.expire_minutes', 5)),
            'otp_attempts' => 0,
            'otp_sent_count' => $sentToday + 1,
            'otp_sent_date' => $today,
        ])->save();

        return $code;
    }
}

if (! function_exists('verifyOtp')) {
    /**
     * Check a submitted OTP. Expired codes and codes that exceeded the attempt limit are rejected,
     * and a matching code is cleared so it can be used only once.
     */
    function verifyOtp(Model $model, $code): bool
    {
        $code = preg_replace('/\D/', '', (string) $code);

        if (blank($model->otp) || blank($code)) {
            return false;
        }

        if (! $model->otp_expires_at || Carbon::parse($model->otp_expires_at)->isPast()) {
            $model->forceFill(['otp' => null, 'otp_expires_at' => null])->save();

            return false;
        }

        if ((int) $model->otp_attempts >= (int) config('auth.otp.max_attempts', 5)) {
            $model->forceFill(['otp' => null, 'otp_expires_at' => null])->save();

            return false;
        }

        if (Hash::check($code, $model->otp)) {
            $model->forceFill(['otp' => null, 'otp_expires_at' => null, 'otp_attempts' => 0])->save();

            return true;
        }

        $model->forceFill(['otp_attempts' => (int) $model->otp_attempts + 1])->save();

        return false;
    }
}

if (! function_exists('limitVerification')) {
    /**
     * Issue an OTP (respecting the daily limit) and queue it by SMS to the model's phone.
     * Returns false when the daily limit is reached or the phone number is invalid.
     */
    function limitVerification($user)
    {
        $phoneNumber = validationMobileNumber($user->phone);

        if (! $phoneNumber) {
            return false;
        }

        $code = issueOtp($user);

        if ($code === null) {
            return false;
        }

        SendSmsJob::dispatch($phoneNumber, config('app.name').' verification code: '.$code);

        return true;
    }
}

if (! function_exists('storeOtp')) {
    /**
     * Store a caller-generated OTP (hashed, with expiry). Prefer issueOtp() which also enforces limits.
     */
    function storeOtp($clientObject, $otp)
    {
        $clientObject->forceFill([
            'otp' => Hash::make((string) $otp),
            'otp_expires_at' => Carbon::now()->addMinutes((int) config('auth.otp.expire_minutes', 5)),
            'otp_attempts' => 0,
        ])->save();

        return true;
    }
}

if (! function_exists('setting')) {
    /**
     * Read a setting by "group.key": setting('delivery.default_fee', 80).
     * Falls back to $default (then the schema default) when nothing is stored, and to
     * $default when the Setting module is unavailable. Write with SettingService::set().
     */
    function setting(string $key, mixed $default = null): mixed
    {
        $service = SettingService::class;

        if (! class_exists($service) || ! app()->bound('config')) {
            return $default;
        }

        return app($service)->get($key, $default);
    }
}

if (! function_exists('money')) {
    /**
     * Format an amount for display: money('1200.00') => "৳1,200", money('99.50') => "৳99.50".
     * In the bn locale the digits are Bangla: "৳১,২০০".
     */
    function money($amount): string
    {
        if (is_float($amount)) {
            // Display-only conversion of a stray float; never used for arithmetic.
            $amount = number_format($amount, 2, '.', '');
        }

        $symbol = function_exists('setting') ? (string) setting('general.currency_symbol', '৳') : '৳';

        // Bangla i18n: display digits follow the locale (৳১,২০০). Never feed this into inputs or maths.
        return bn_digits(Money::from($amount)->format($symbol ?: '৳'));
    }
}

if (! function_exists('bn_digits')) {
    /**
     * Bangla i18n: swap 0-9 for Bangla digits (০-৯) when the app locale is bn; unchanged otherwise.
     * Display only: never use it on input values, phone numbers, order numbers, SKUs or codes.
     */
    function bn_digits(string|int|float|null $value): string
    {
        $value = (string) $value;

        if (app()->getLocale() !== 'bn') {
            return $value;
        }

        return strtr($value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
    }
}

if (! function_exists('localized_number')) {
    /**
     * Bangla i18n: a grouped display number in the current locale's digits:
     * localized_number(1200) => "1,200" (en) / "১,২০০" (bn). Null renders as an empty string.
     */
    function localized_number(int|float|string|null $number, int $decimals = 0): string
    {
        if ($number === null || $number === '') {
            return '';
        }

        if (is_string($number) && ! is_numeric($number)) {
            return bn_digits($number);
        }

        return bn_digits(number_format((float) $number, $decimals));
    }
}

if (! function_exists('localized_date')) {
    /**
     * Bangla i18n: a display date with translated month/day names and locale digits:
     * localized_date($order->created_at) => "19 Dec 2026" (en) / "১৯ ডিসেম্বর ২০২৬" (bn).
     * Accepts a Carbon/DateTime, a date string or a timestamp. Null renders as an empty string.
     */
    function localized_date(mixed $date, string $format = 'd M Y'): string
    {
        if ($date === null || $date === '') {
            return '';
        }

        try {
            $carbon = $date instanceof DateTimeInterface
                ? Carbon::instance($date)
                : (is_int($date) ? Carbon::createFromTimestamp($date, config('app.timezone')) : Carbon::parse((string) $date));
        } catch (Throwable) {
            return '';
        }

        $locale = app()->getLocale();

        if ($locale === 'bn') {
            // Carbon's short Bangla months ("ডিসে") read oddly; Bangla shops print the full name.
            $format = preg_replace('/(?<!\\\\)M/', 'F', $format) ?? $format;
        }

        return bn_digits($carbon->locale($locale)->translatedFormat($format));
    }
}
