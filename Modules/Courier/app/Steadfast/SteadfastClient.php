<?php

namespace Modules\Courier\Steadfast;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Support\Redactor;
use Throwable;

/**
 * Thin HTTP client for the Steadfast (packzy) API v1.
 *
 * - 15s timeout; retried once more (2 attempts) on connection errors only, never on an HTTP error
 *   reply, so a create_order that reached Steadfast is not sent twice by us.
 * - Never throws for API or network failures: every call returns a SteadfastResponse.
 * - Credentials are sent as headers only. They are never logged, and describeRequest() / every
 *   returned body is redacted.
 */
class SteadfastClient
{
    public const DEFAULT_BASE_URL = 'https://portal.packzy.com/api/v1';

    public const TIMEOUT = 15;

    public function __construct(
        private readonly ?string $apiKey,
        private readonly ?string $secretKey,
        private readonly string $baseUrl = self::DEFAULT_BASE_URL,
    ) {}

    /** Credentials from settings (decrypted by SettingService). */
    public static function fromSettings(): self
    {
        $base = setting('courier.steadfast_base_url');

        return new self(
            self::stringOrNull(setting('courier.steadfast_api_key')),
            self::stringOrNull(setting('courier.steadfast_secret_key')),
            is_string($base) && $base !== '' ? $base : self::DEFAULT_BASE_URL,
        );
    }

    /** Credentials from a saved courier account (decrypted by the model casts). */
    public static function forAccount(CourierAccount $account): self
    {
        if ($account->isLegacy()) {
            return self::fromSettings();
        }

        return new self(
            $account->credential('api_key'),
            $account->credential('secret_key'),
            is_string($account->base_url) && trim($account->base_url) !== '' ? trim($account->base_url) : self::DEFAULT_BASE_URL,
        );
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== null && $this->secretKey !== null;
    }

    public function baseUrl(): string
    {
        return rtrim($this->baseUrl, '/');
    }

    /** @param  array<string, mixed>  $body */
    public function createOrder(array $body): SteadfastResponse
    {
        return $this->send('POST', 'create_order', $body);
    }

    public function statusByConsignmentId(string $consignmentId): SteadfastResponse
    {
        return $this->send('GET', 'status_by_cid/'.rawurlencode($consignmentId));
    }

    public function statusByInvoice(string $invoice): SteadfastResponse
    {
        return $this->send('GET', 'status_by_invoice/'.rawurlencode($invoice));
    }

    public function statusByTrackingCode(string $trackingCode): SteadfastResponse
    {
        return $this->send('GET', 'status_by_trackingcode/'.rawurlencode($trackingCode));
    }

    public function balance(): SteadfastResponse
    {
        return $this->send('GET', 'get_balance');
    }

    /** GET /ping: reachability only, sent without the API keys. */
    public function ping(): SteadfastResponse
    {
        return $this->send('GET', 'ping', auth: false);
    }

    /**
     * POST /create_order/bulk-order (or /extended): up to 500 parcels. Steadfast expects the list as a
     * JSON-encoded string in "data".
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function bulkOrder(array $items, bool $extended = false): SteadfastResponse
    {
        $path = $extended ? 'create_order/bulk-order/extended' : 'create_order/bulk-order';

        return $this->send('POST', $path, ['data' => json_encode(array_values($items), JSON_UNESCAPED_UNICODE)]);
    }

    public function statusWithReturnByConsignmentId(string $consignmentId): SteadfastResponse
    {
        return $this->send('GET', 'status_with_return_status_by_cid/'.rawurlencode($consignmentId));
    }

    public function trackingsByInvoice(string $invoice): SteadfastResponse
    {
        return $this->send('GET', 'trackings_by_invoice/'.rawurlencode($invoice));
    }

    public function parcelStates(): SteadfastResponse
    {
        return $this->send('GET', 'parcel_states');
    }

    public function parcelsInState(string $state, int $page = 1): SteadfastResponse
    {
        return $this->send('GET', 'parcel_states/'.rawurlencode($state), query: ['page' => max(1, $page)]);
    }

    /**
     * GET /stats for parcels booked between two dates (Y-m-d). The guide does not name the query
     * parameters, so both common spellings are sent; unknown parameters are ignored by the API.
     */
    public function stats(string $from, string $to): SteadfastResponse
    {
        return $this->send('GET', 'stats', query: ['start_date' => $from, 'end_date' => $to, 'from' => $from, 'to' => $to]);
    }

    /** @param  array<string, mixed>  $body */
    public function createPickupRequest(array $body): SteadfastResponse
    {
        return $this->send('POST', 'create_pickup_request', $body);
    }

    /** @param  array<string, mixed>  $body  consignment_id | invoice | tracking_code, plus reason */
    public function createReturnRequest(array $body): SteadfastResponse
    {
        return $this->send('POST', 'create_return_request', $body);
    }

    public function returnRequests(int $page = 1): SteadfastResponse
    {
        return $this->send('GET', 'get_return_requests', query: ['page' => max(1, $page)]);
    }

    public function returnRequest(string $id): SteadfastResponse
    {
        return $this->send('GET', 'get_return_request/'.rawurlencode($id));
    }

    public function payments(int $page = 1): SteadfastResponse
    {
        return $this->send('GET', 'payments', query: ['page' => max(1, $page)]);
    }

    public function payment(string $paymentId): SteadfastResponse
    {
        return $this->send('GET', 'payments/'.rawurlencode($paymentId));
    }

    public function policeStations(): SteadfastResponse
    {
        return $this->send('GET', 'police_stations');
    }

    public function fraudCheck(string $phone): SteadfastResponse
    {
        return $this->send('GET', 'fraud_check/score/'.rawurlencode($phone));
    }

    /**
     * What we store as a shipment's request_payload: method, URL, redacted headers and the body.
     *
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    public function describeRequest(string $method, string $path, ?array $body = null): array
    {
        return Redactor::redact([
            'method' => $method,
            'url' => $this->baseUrl().'/'.ltrim($path, '/'),
            'headers' => [
                'Api-Key' => Redactor::MASK,
                'Secret-Key' => Redactor::MASK,
                'Content-Type' => 'application/json',
            ],
            'body' => $body,
        ], $this->secrets());
    }

    /** @return list<string|null> */
    public function secrets(): array
    {
        return [$this->apiKey, $this->secretKey];
    }

    /**
     * @param  array<string, mixed>|null  $body
     * @param  array<string, scalar>  $query
     */
    private function send(string $method, string $path, ?array $body = null, bool $auth = true, array $query = []): SteadfastResponse
    {
        if ($auth && ! $this->isConfigured()) {
            return new SteadfastResponse(false, null, null, __('courier::courier.errors.not_configured_api'));
        }

        try {
            $request = $this->request($auth);
            $response = $method === 'POST' ? $request->post($path, $body ?? []) : $request->get($path, $query);
        } catch (ConnectionException) {
            Log::warning('Steadfast API unreachable.', ['endpoint' => $path]);

            return new SteadfastResponse(false, null, null, __('courier::courier.errors.unreachable'));
        } catch (Throwable $e) {
            Log::warning('Steadfast API call failed.', ['endpoint' => $path, 'exception' => $e::class]);

            return new SteadfastResponse(false, null, null, __('courier::courier.errors.unexpected_failure'));
        }

        return $this->interpret($response);
    }

    private function request(bool $auth = true): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->withHeaders($auth ? [
                'Api-Key' => (string) $this->apiKey,
                'Secret-Key' => (string) $this->secretKey,
            ] : [])
            ->acceptJson()
            ->asJson()
            ->timeout(self::TIMEOUT)
            ->connectTimeout(10)
            ->retry(2, 500, fn (Throwable $e) => $e instanceof ConnectionException, throw: false);
    }

    private function interpret(Response $response): SteadfastResponse
    {
        $json = $response->json();
        $data = is_array($json)
            ? Redactor::redact($json, $this->secrets())
            : ['raw' => Redactor::scrubString(Str::limit((string) $response->body(), 500), array_filter($this->secrets()))];
        $status = $response->status();

        $error = match (true) {
            $status === 401 || $status === 403 => __('courier::courier.errors.credentials_rejected'),
            $status === 429 => __('courier::courier.errors.rate_limited'),
            $status === 422 => __('courier::courier.errors.rejected', ['reason' => $this->apiMessage($data, 'HTTP 422')]),
            $response->serverError() => __('courier::courier.errors.server_error', ['status' => $status]),
            $response->failed() => __('courier::courier.errors.rejected', ['reason' => $this->apiMessage($data, "HTTP {$status}")]),
            ! is_array($json) => __('courier::courier.errors.unexpected_response'),
            isset($json['status']) && is_numeric($json['status']) && (int) $json['status'] !== 200 => __('courier::courier.errors.rejected', ['reason' => $this->apiMessage($data, 'status '.$json['status'])]),
            default => null,
        };

        return new SteadfastResponse($error === null, $status, $data, $error);
    }

    /** A short, admin-safe message from an error body ("message", or the first validation error). */
    private function apiMessage(array $data, string $fallback): string
    {
        $message = null;

        if (isset($data['errors']) && is_array($data['errors'])) {
            $first = collect($data['errors'])->flatten()->first(fn ($v) => is_string($v) && $v !== '');
            $message = is_string($first) ? $first : null;
        }

        if ($message === null && isset($data['message']) && is_string($data['message']) && $data['message'] !== '') {
            $message = $data['message'];
        }

        return Str::limit(strip_tags($message ?? $fallback), 200);
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
