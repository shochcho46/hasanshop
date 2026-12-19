<?php

namespace Modules\Courier\Steadfast;

use Illuminate\Support\Facades\Cache;
use Modules\Courier\Contracts\Capabilities\AccountReports;
use Modules\Courier\Contracts\Capabilities\BulkBooking;
use Modules\Courier\Contracts\Capabilities\FraudCheck;
use Modules\Courier\Contracts\Capabilities\HasBalance;
use Modules\Courier\Contracts\Capabilities\Lookups;
use Modules\Courier\Contracts\Capabilities\Payments;
use Modules\Courier\Contracts\Capabilities\Pickups;
use Modules\Courier\Contracts\Capabilities\Returns;
use Modules\Courier\Contracts\Capabilities\TrackingHistory;
use Modules\Courier\Contracts\CourierProvider;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Support\BookingResult;
use Modules\Courier\Support\CourierReply;
use Modules\Courier\Support\CourierStatus;
use Modules\Courier\Support\StatusResult;
use Modules\Order\Models\Order;
use Modules\User\Support\PhoneNormalizer;

/**
 * Steadfast Courier (portal.packzy.com): every endpoint of the API v1.
 *
 * Bound to a saved CourierAccount (its own keys), or, without one, to the legacy Settings → Courier
 * credentials (keys steadfast_*).
 */
class SteadfastProvider implements AccountReports, BulkBooking, CourierProvider, FraudCheck, HasBalance, Lookups, Payments, Pickups, Returns, TrackingHistory
{
    public const BULK_LIMIT = 500;

    public const POLICE_STATIONS_TTL = 86400;

    /** @var (\Closure(): SteadfastClient)|null */
    private ?\Closure $clientFactory;

    /** @param  (\Closure(): SteadfastClient)|null  $clientFactory  defaults to the account (or the current settings) */
    public function __construct(?\Closure $clientFactory = null, private readonly ?CourierAccount $account = null)
    {
        $this->clientFactory = $clientFactory;
    }

    /** The saved account this provider books with; null for the legacy Settings credentials. */
    public function account(): ?CourierAccount
    {
        return $this->account !== null && ! $this->account->isLegacy() ? $this->account : null;
    }

    public function id(): string
    {
        return CourierShipment::STEADFAST;
    }

    public function label(): string
    {
        return 'Steadfast';
    }

    public function isEnabled(): bool
    {
        if ($this->account() !== null) {
            return (bool) $this->account()->is_active;
        }

        return (bool) setting('courier.steadfast_enabled', false);
    }

    public function isConfigured(): bool
    {
        return $this->client()->isConfigured();
    }

    /** A client built from the settings as they are now (so a settings change applies immediately). */
    public function client(): SteadfastClient
    {
        if ($this->clientFactory) {
            return ($this->clientFactory)();
        }

        return $this->account() !== null ? SteadfastClient::forAccount($this->account()) : SteadfastClient::fromSettings();
    }

    public function book(Order $order, array $data): BookingResult
    {
        $client = $this->client();

        $body = [
            'invoice' => (string) $data['invoice'],
            'recipient_name' => (string) $data['recipient_name'],
            'recipient_phone' => (string) $data['recipient_phone'],
            'recipient_address' => (string) $data['recipient_address'],
            // Steadfast expects a JSON number. The value is a validated 2-decimal amount from Money,
            // cast only for transport (no arithmetic on it).
            'cod_amount' => $this->jsonAmount((string) $data['cod_amount']),
        ];

        if (($data['note'] ?? null) !== null && $data['note'] !== '') {
            $body['note'] = (string) $data['note'];
        }

        $request = $client->describeRequest('POST', 'create_order', $body);
        $response = $client->createOrder($body);

        if (! $response->ok) {
            return BookingResult::failure((string) $response->error, $request, $response->data);
        }

        $consignmentId = $response->get('consignment.consignment_id');

        if (! is_scalar($consignmentId) || (string) $consignmentId === '') {
            return BookingResult::failure(__('courier::courier.errors.no_consignment_id'), $request, $response->data);
        }

        $tracking = $response->get('consignment.tracking_code');

        return BookingResult::success(
            (string) $consignmentId,
            is_scalar($tracking) && (string) $tracking !== '' ? (string) $tracking : null,
            CourierStatus::normalize($response->get('consignment.status')),
            $request,
            $response->data,
        );
    }

    public function status(CourierShipment $shipment): StatusResult
    {
        $client = $this->client();

        $response = match (true) {
            filled($shipment->consignment_id) => $client->statusByConsignmentId((string) $shipment->consignment_id),
            filled($shipment->tracking_code) => $client->statusByTrackingCode((string) $shipment->tracking_code),
            default => $client->statusByInvoice($shipment->invoice),
        };

        if (! $response->ok) {
            return StatusResult::failure((string) $response->error, $response->data);
        }

        $status = $response->get('delivery_status');

        if (! is_scalar($status) || (string) $status === '') {
            return StatusResult::failure(__('courier::courier.errors.no_status'), $response->data);
        }

        return StatusResult::success((string) $status, $response->data);
    }

    public function testConnection(): bool
    {
        return $this->client()->balance()->ok;
    }

    /** The account balance as a decimal string, or null when the call fails. */
    public function balance(): ?string
    {
        $response = $this->client()->balance();
        $balance = $response->ok ? $response->get('current_balance') : null;

        return is_numeric($balance) ? (string) $balance : null;
    }

    // ---------- Capabilities (admin tools) ----------

    public function balanceReply(): CourierReply
    {
        return $this->reply($this->client()->balance());
    }

    public function bulkLimit(): int
    {
        return self::BULK_LIMIT;
    }

    public function bulkBook(array $items): CourierReply
    {
        $body = array_map(fn (array $item) => array_filter([
            'invoice' => (string) $item['invoice'],
            'recipient_name' => (string) $item['recipient_name'],
            'recipient_phone' => (string) $item['recipient_phone'],
            'recipient_address' => (string) $item['recipient_address'],
            'cod_amount' => $this->jsonAmount((string) $item['cod_amount']),
            'note' => isset($item['note']) && $item['note'] !== '' ? (string) $item['note'] : null,
        ], fn ($v) => $v !== null), array_slice(array_values($items), 0, self::BULK_LIMIT));

        // The extended endpoint explains a rejected row with field messages instead of codes.
        return $this->reply($this->client()->bulkOrder($body, extended: true));
    }

    public function trackingHistory(CourierShipment $shipment): CourierReply
    {
        return $this->reply($this->client()->trackingsByInvoice($shipment->invoice));
    }

    public function returnStatus(CourierShipment $shipment): CourierReply
    {
        if (blank($shipment->consignment_id)) {
            return new CourierReply(false, null, null, __('courier::courier.errors.no_consignment'));
        }

        return $this->reply($this->client()->statusWithReturnByConsignmentId((string) $shipment->consignment_id));
    }

    public function parcelStates(): CourierReply
    {
        return $this->reply($this->client()->parcelStates());
    }

    public function parcelsInState(string $state, int $page = 1): CourierReply
    {
        return $this->reply($this->client()->parcelsInState($state, $page));
    }

    public function stats(string $from, string $to): CourierReply
    {
        return $this->reply($this->client()->stats($from, $to));
    }

    public function createPickup(array $data): CourierReply
    {
        return $this->reply($this->client()->createPickupRequest(array_filter($data, fn ($v) => $v !== null && $v !== '')));
    }

    public function createReturn(array $data): CourierReply
    {
        return $this->reply($this->client()->createReturnRequest(array_filter($data, fn ($v) => $v !== null && $v !== '')));
    }

    public function returnRequests(int $page = 1): CourierReply
    {
        return $this->reply($this->client()->returnRequests($page));
    }

    public function returnRequest(string $id): CourierReply
    {
        return $this->reply($this->client()->returnRequest($id));
    }

    public function payments(int $page = 1): CourierReply
    {
        return $this->reply($this->client()->payments($page));
    }

    public function payment(string $id): CourierReply
    {
        return $this->reply($this->client()->payment($id));
    }

    public function ping(): CourierReply
    {
        return $this->reply($this->client()->ping());
    }

    /** Cached for a day per account (the list rarely changes); failures are not cached. */
    public function policeStations(): CourierReply
    {
        $key = 'courier:steadfast:police-stations:'.($this->account()?->id ?? 'settings');

        if (is_array($cached = Cache::get($key))) {
            return new CourierReply(true, 200, $cached);
        }

        $reply = $this->reply($this->client()->policeStations());

        if ($reply->ok && $reply->data !== null) {
            Cache::put($key, $reply->data, self::POLICE_STATIONS_TTL);
        }

        return $reply;
    }

    public function fraudCheck(string $phone): CourierReply
    {
        return $this->reply($this->client()->fraudCheck(PhoneNormalizer::normalize($phone) ?? trim($phone)));
    }

    private function reply(SteadfastResponse $response): CourierReply
    {
        return new CourierReply($response->ok, $response->httpStatus, $response->data, $response->error);
    }

    private function jsonAmount(string $decimal): int|float
    {
        return str_ends_with($decimal, '.00') ? (int) substr($decimal, 0, -3) : (float) $decimal;
    }
}
