<?php

namespace Modules\Payment\Gateways;

use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Modules\Order\Models\Order;
use Modules\Payment\Contracts\PaymentGateway;
use Modules\Payment\Enums\TransactionStatus;
use Modules\Payment\Exceptions\PaymentInitiationFailed;
use Modules\Payment\Models\Payment;
use Modules\Payment\Models\PaymentTransaction;
use Modules\Payment\Support\InlineResult;
use Modules\Payment\Support\RedirectResult;
use Modules\Payment\Support\VerificationResult;
use Modules\Setting\Services\SettingService;
use Throwable;

/**
 * SSLCommerz (v4) hosted checkout, per the official integration docs.
 *
 * - Session: POST {base}/gwprocess/v4/api.php → redirect the customer to GatewayPageURL.
 * - Verification: GET {base}/validator/api/validationserverAPI.php?val_id=…&store_id=…&store_passwd=…&format=json
 *   Accepted only when status is VALID or VALIDATED, tran_id matches our pending transaction,
 *   the currency is BDT and the amount equals the transaction amount and the order grand_total.
 *
 * Credentials come from settings (payment.sslcommerz_store_id / _store_password, encrypted) and are
 * never written to request_payload / response_payload or logs.
 */
class SslCommerzGateway implements PaymentGateway
{
    public const ID = 'sslcommerz';

    public const SANDBOX_URL = 'https://sandbox.sslcommerz.com';

    public const LIVE_URL = 'https://securepay.sslcommerz.com';

    public const SESSION_PATH = '/gwprocess/v4/api.php';

    public const VALIDATION_PATH = '/validator/api/validationserverAPI.php';

    public const CURRENCY = 'BDT';

    public function __construct(private readonly SettingService $settings) {}

    public function id(): string
    {
        return self::ID;
    }

    public function label(): string
    {
        return 'SSLCommerz';
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function isConfigured(): bool
    {
        return $this->storeId() !== '' && $this->storePassword() !== '';
    }

    public function baseUrl(): string
    {
        return (bool) $this->settings->get('payment.sandbox', true) ? self::SANDBOX_URL : self::LIVE_URL;
    }

    public function initiate(Order $order, Payment $payment): RedirectResult|InlineResult
    {
        if (! $this->isConfigured()) {
            throw new PaymentInitiationFailed(__('payment::payment.messages.not_configured'));
        }

        $amount = Money::of((string) $order->grand_total);
        $tranId = $this->nextTransactionId($order);

        $payload = [
            'store_id' => $this->storeId(),
            'store_passwd' => $this->storePassword(),
            'total_amount' => $amount->toDecimal(),
            'currency' => self::CURRENCY,
            'tran_id' => $tranId,
            'success_url' => route('payment.sslcommerz.success'),
            'fail_url' => route('payment.sslcommerz.fail'),
            'cancel_url' => route('payment.sslcommerz.cancel'),
            'ipn_url' => route('webhooks.sslcommerz.ipn'),
            'cus_name' => Str::limit($order->customer_name, 50, ''),
            'cus_email' => $this->customerEmail($order),
            'cus_phone' => $order->customer_phone,
            'cus_add1' => Str::limit($order->customer_address, 50, ''),
            'cus_city' => $order->delivery_zone === 'inside_dhaka' ? 'Dhaka' : 'Bangladesh',
            'cus_country' => 'Bangladesh',
            'shipping_method' => 'NO',
            'num_of_item' => (int) $order->items()->sum('quantity'),
            'product_name' => $this->productName($order),
            'product_category' => 'General',
            'product_profile' => 'general',
            'value_a' => $order->order_number,
        ];

        $transaction = PaymentTransaction::create([
            'payment_id' => $payment->id,
            'gateway' => self::ID,
            'transaction_id' => $tranId,
            'status' => TransactionStatus::Pending,
            'amount' => $amount->toDecimal(),
            'currency' => self::CURRENCY,
            'request_payload' => $this->withoutSecrets($payload),
        ]);

        try {
            $response = Http::asForm()->acceptJson()->timeout(30)->post($this->baseUrl().self::SESSION_PATH, $payload);
            $json = (array) ($response->json() ?? []);
        } catch (Throwable $e) {
            Log::warning('SSLCommerz session request failed', ['tran_id' => $tranId, 'error' => $e->getMessage()]);
            $transaction->update(['status' => TransactionStatus::Failed, 'response_payload' => ['error' => 'connection_failed']]);

            throw new PaymentInitiationFailed(__('payment::payment.messages.gateway_unreachable'));
        }

        $gatewayUrl = (string) ($json['GatewayPageURL'] ?? '');

        if (! $response->successful() || strtoupper((string) ($json['status'] ?? '')) !== 'SUCCESS' || ! $this->isHttpsUrl($gatewayUrl)) {
            $transaction->update([
                'status' => TransactionStatus::Failed,
                'response_payload' => $this->withoutSecrets($json + ['http_status' => $response->status()]),
            ]);
            Log::warning('SSLCommerz session rejected', ['tran_id' => $tranId, 'reason' => $json['failedreason'] ?? null, 'http' => $response->status()]);

            throw new PaymentInitiationFailed(__('payment::payment.messages.gateway_rejected'));
        }

        $transaction->update(['response_payload' => $this->withoutSecrets(array_intersect_key($json, array_flip([
            'status', 'failedreason', 'sessionkey', 'GatewayPageURL', 'storeBanner', 'storeLogo',
        ])))]);

        return new RedirectResult($gatewayUrl, $tranId);
    }

    public function verify(array $callbackData): VerificationResult
    {
        $tranId = is_string($callbackData['tran_id'] ?? null) ? trim($callbackData['tran_id']) : '';
        $valId = is_string($callbackData['val_id'] ?? null) ? trim($callbackData['val_id']) : '';

        if ($tranId === '') {
            return VerificationResult::failed(VerificationResult::MISSING_DATA, 'The payment callback is missing the transaction id.');
        }

        /** @var PaymentTransaction|null $transaction */
        $transaction = PaymentTransaction::query()
            ->where('gateway', self::ID)
            ->where('transaction_id', $tranId)
            ->with('payment.order')
            ->first();

        if ($transaction === null || $transaction->payment?->order === null) {
            return VerificationResult::failed(VerificationResult::UNKNOWN_TRANSACTION, 'Unknown payment transaction.');
        }

        // A callback without val_id cannot be validated with the gateway, so it is never accepted.
        if ($valId === '') {
            return VerificationResult::failed(VerificationResult::MISSING_DATA, 'The payment could not be verified.', $transaction);
        }

        if ($transaction->status !== TransactionStatus::Pending) {
            return VerificationResult::failed(VerificationResult::ALREADY_PROCESSED, 'This payment was already processed.', $transaction);
        }

        if (! $this->isConfigured()) {
            return VerificationResult::failed(VerificationResult::NOT_CONFIGURED, 'Online payment is not configured.', $transaction);
        }

        try {
            $response = Http::acceptJson()->timeout(30)->get($this->baseUrl().self::VALIDATION_PATH, [
                'val_id' => $valId,
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'format' => 'json',
            ]);
            $json = (array) ($response->json() ?? []);
        } catch (Throwable $e) {
            Log::warning('SSLCommerz validation request failed', ['tran_id' => $tranId, 'error' => $e->getMessage()]);

            return VerificationResult::failed(VerificationResult::GATEWAY_ERROR, 'The payment gateway could not be reached to verify the payment.', $transaction);
        }

        $json = $this->withoutSecrets($json);

        if (! $response->successful()) {
            return VerificationResult::failed(VerificationResult::GATEWAY_ERROR, 'The payment gateway could not verify the payment.', $transaction, $json);
        }

        $status = strtoupper((string) ($json['status'] ?? ''));

        if (! in_array($status, ['VALID', 'VALIDATED'], true)) {
            return VerificationResult::failed(VerificationResult::INVALID, 'The payment was not confirmed by the gateway.', $transaction, $json);
        }

        if ((string) ($json['tran_id'] ?? '') !== $transaction->transaction_id) {
            return VerificationResult::failed(VerificationResult::INVALID, 'The verified payment belongs to a different transaction.', $transaction, $json);
        }

        $currency = strtoupper((string) ($json['currency_type'] ?? $json['currency'] ?? ''));
        if ($currency !== self::CURRENCY || (isset($json['currency']) && strtoupper((string) $json['currency']) !== self::CURRENCY)) {
            return VerificationResult::failed(VerificationResult::CURRENCY_MISMATCH, 'The payment currency does not match.', $transaction, $json);
        }

        $paid = $this->money($json['currency_amount'] ?? $json['amount'] ?? null);
        $expected = Money::of((string) $transaction->payment->order->grand_total);

        if ($paid === null || ! $paid->equals($expected) || ! $paid->equals(Money::of((string) $transaction->amount))) {
            return VerificationResult::failed(VerificationResult::AMOUNT_MISMATCH, 'The paid amount does not match the order total.', $transaction, $json);
        }

        $reference = isset($json['bank_tran_id']) && is_scalar($json['bank_tran_id']) ? Str::limit((string) $json['bank_tran_id'], 120, '') : null;

        return VerificationResult::valid($transaction, $valId, $paid, $reference, $json);
    }

    public function handleIpn(Request $request): VerificationResult
    {
        return $this->verify($request->all());
    }

    private function storeId(): string
    {
        return trim((string) $this->settings->get('payment.sslcommerz_store_id', ''));
    }

    private function storePassword(): string
    {
        return (string) $this->settings->get('payment.sslcommerz_store_password', '');
    }

    /** "ORD-202612-00001-1", "-2" for the next attempt, ... (unique column). */
    private function nextTransactionId(Order $order): string
    {
        $attempt = PaymentTransaction::query()->where('transaction_id', 'like', $order->order_number.'-%')->count() + 1;

        while (PaymentTransaction::query()->where('transaction_id', $order->order_number.'-'.$attempt)->exists()) {
            $attempt++;
        }

        return $order->order_number.'-'.$attempt;
    }

    private function customerEmail(Order $order): string
    {
        $candidates = [$order->customer?->email, $this->settings->get('general.email')];

        foreach ($candidates as $email) {
            if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return $email;
            }
        }

        // SSLCommerz requires cus_email; customers may check out with a phone number only.
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'example.com';

        return 'noreply@'.(str_contains($host, '.') ? $host : $host.'.local');
    }

    private function productName(Order $order): string
    {
        $names = $order->items()->pluck('product_name')->all();

        return Str::limit(implode(', ', $names) ?: $order->order_number, 250, '');
    }

    private function money(mixed $value): ?Money
    {
        if (! is_scalar($value)) {
            return null;
        }

        $string = trim((string) $value);

        // SSLCommerz returns e.g. "1150.00"; some responses carry more decimals ("1150.0000").
        if (preg_match('/^(\d+)(?:\.(\d+))?$/', $string, $m)) {
            $fraction = $m[2] ?? '';
            if (strlen($fraction) > 2 && trim(substr($fraction, 2), '0') !== '') {
                return null; // sub-paisa amounts never equal an order total
            }

            try {
                return Money::of($m[1].'.'.str_pad(substr($fraction, 0, 2), 2, '0'));
            } catch (InvalidArgumentException) {
                return null;
            }
        }

        return null;
    }

    private function isHttpsUrl(string $url): bool
    {
        return $url !== '' && str_starts_with(strtolower($url), 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withoutSecrets(array $data): array
    {
        foreach (array_keys($data) as $key) {
            if (is_string($key) && preg_match('/passw|secret|signature_key|verify_key/i', $key)) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
