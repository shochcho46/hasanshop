<?php

namespace Modules\Courier\Services;

use App\Models\Admin;
use App\Support\Money;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Courier\Contracts\Capabilities\BulkBooking;
use Modules\Courier\Contracts\CourierProvider;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Enums\StatusLogSource;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Support\BookingResult;
use Modules\Courier\Support\BulkBookingResult;
use Modules\Courier\Support\CourierReply;
use Modules\Courier\Support\CourierStatus;
use Modules\Courier\Support\StatusResult;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\InvalidOrderTransition;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use Modules\Order\Services\OrderStateMachine;
use Modules\Order\Support\Actor;
use Modules\User\Rules\BdMobileNumber;
use Modules\User\Support\PhoneNormalizer;
use Throwable;

/**
 * Courier bookings with strict idempotency (CLAUDE.md §7, SPEC P9):
 *
 * 1. In a DB transaction with the order row locked, the (order, provider) shipment row is found or
 *    created with status "booking". booked/manual → returned as-is (no API call); booking younger than
 *    2 minutes → 409; cancelled → 422; failed (or a stale booking) → retried, attempts + 1.
 * 2. The API is called outside the DB lock, guarded by Cache::lock("courier:order:{id}", 30).
 * 3. Success → booked (consignment id, tracking code, response). Failure → failed + friendly last_error.
 *
 * Booking never marks the order delivered. It moves to shipped only when the admin asks for it.
 */
class ShipmentService
{
    /** A "booking" row younger than this is treated as in flight. */
    public const BOOKING_TIMEOUT_SECONDS = 120;

    public const LOCK_SECONDS = 30;

    public const AMOUNT_REGEX = 'regex:/^\d{1,9}(\.\d{1,2})?$/';

    public function __construct(
        private readonly CourierManager $couriers,
        private readonly OrderService $orders,
        private readonly OrderStateMachine $stateMachine,
        private readonly StatusMapper $mapper,
    ) {}

    /**
     * Fields the admin may change in the booking modal before sending.
     *
     * @return array<string, mixed>
     */
    public static function overrideRules(): array
    {
        return [
            'recipient_name' => ['sometimes', 'required', 'string', 'max:100'],
            'recipient_phone' => ['sometimes', 'required', 'string', 'max:20', new BdMobileNumber],
            'recipient_address' => ['sometimes', 'required', 'string', 'max:250'],
            'cod_amount' => ['sometimes', 'required', 'string', self::AMOUNT_REGEX],
            'note' => ['sometimes', 'nullable', 'string', 'max:300'],
            'mark_shipped' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public static function manualRules(): array
    {
        return [
            'consignment_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'tracking_code' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'courier_status' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            'mark_shipped' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Send the order to the courier (or return its existing booking).
     *
     * @param  array{recipient_name?: string, recipient_phone?: string, recipient_address?: string, cod_amount?: string, note?: ?string, mark_shipped?: bool}  $overrides
     *
     * @throws CourierException 409 in progress / 422 not allowed or not configured
     * @throws ValidationException invalid overrides
     */
    public function book(Order $order, ?Admin $admin = null, array $overrides = [], ?string $providerId = null, ?CourierAccount $account = null): CourierShipment
    {
        $overrides = Validator::make($overrides, self::overrideRules())->validate();
        $markShipped = (bool) Arr::pull($overrides, 'mark_shipped', false);
        $provider = $this->providerFor($providerId, $account);

        /** @var array{0: CourierShipment, 1: array<string, string|null>|null} $prepared */
        $prepared = DB::transaction(function () use ($order, $overrides, $provider) {
            $locked = $this->orders->lock($order);

            /** @var CourierShipment|null $existing */
            $existing = CourierShipment::query()
                ->where('order_id', $locked->id)
                ->where('provider', $provider->id())
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                if ($existing->status->hasConsignment()) {
                    return [$existing, null]; // idempotent: already booked, no API call
                }

                if ($existing->isBookingInProgress(self::BOOKING_TIMEOUT_SECONDS)) {
                    throw CourierException::inProgress();
                }

                if ($existing->status === ShipmentStatus::Cancelled) {
                    throw CourierException::cancelledByCourier();
                }
            }

            // Confirmed orders are booked; a shipped order may only retry an earlier failed attempt.
            $bookable = $locked->status === OrderStatus::Confirmed
                || ($locked->status === OrderStatus::Shipped && $existing !== null);

            if (! $bookable) {
                throw CourierException::orderNotBookable(strtolower($locked->status->label()));
            }

            if (! $provider->isEnabled() || ! $provider->isConfigured()) {
                throw CourierException::notConfigured($provider->label());
            }

            $data = $this->bookingData($locked, $overrides);

            $shipment = $existing ?? new CourierShipment([
                'order_id' => $locked->id,
                'provider' => $provider->id(),
            ]);

            $shipment->fill([
                'courier_account_id' => $provider->account()?->id,
                'invoice' => $data['invoice'],
                'status' => ShipmentStatus::Booking,
                'cod_amount' => $data['cod_amount'],
                'last_error' => null,
                'request_payload' => ['fields' => $data],
            ]);
            $shipment->attempts = min(255, (int) $shipment->attempts + 1);
            $shipment->updated_at = now(); // a retry restarts the in-flight window
            $shipment->save();

            return [$shipment, $data];
        });

        [$shipment, $data] = $prepared;

        if ($data === null) {
            return $shipment;
        }

        $lock = Cache::lock("courier:order:{$order->id}", self::LOCK_SECONDS);

        if (! $lock->get()) {
            throw CourierException::inProgress();
        }

        try {
            try {
                $result = $provider->book($order, $data);
            } catch (Throwable $e) {
                Log::error('Courier booking crashed.', ['order_id' => $order->id, 'provider' => $provider->id(), 'exception' => $e::class]);
                $result = BookingResult::failure(__('courier::courier.errors.booking_crashed'), []);
            }

            $shipment = $this->storeBookingResult($shipment, $result);
        } finally {
            $lock->release();
        }

        if ($result->successful && $markShipped) {
            $this->markShipped($order, $admin, "Sent to {$provider->label()} (consignment {$shipment->consignment_id})");
        }

        return $shipment;
    }

    /**
     * Retry a failed booking with the details sent last time.
     *
     * @throws CourierException
     */
    public function retry(CourierShipment $shipment, ?Admin $admin = null): CourierShipment
    {
        if ($shipment->status->hasConsignment()) {
            return $shipment;
        }

        $previous = (array) ($shipment->request_payload['fields'] ?? []);
        $overrides = array_filter([
            'recipient_name' => $previous['recipient_name'] ?? null,
            'recipient_phone' => $previous['recipient_phone'] ?? null,
            'recipient_address' => $previous['recipient_address'] ?? null,
            'cod_amount' => $shipment->cod_amount !== null ? Money::of($shipment->cod_amount)->toDecimal() : null,
        ], fn ($v) => is_string($v) && $v !== '');

        if (isset($previous['admin_note']) && is_string($previous['admin_note'])) {
            $overrides['note'] = $previous['admin_note'];
        }

        return $this->book($shipment->order()->firstOrFail(), $admin, $overrides, $shipment->provider, $shipment->account()->first());
    }

    /**
     * Fallback while the courier API is unavailable: record a consignment entered by hand.
     *
     * @param  array{consignment_id: string, tracking_code: string, courier_status?: ?string, note?: ?string, mark_shipped?: bool}  $input
     *
     * @throws CourierException|ValidationException
     */
    public function manual(Order $order, array $input, ?Admin $admin = null, ?string $providerId = null, ?CourierAccount $account = null): CourierShipment
    {
        $input = Validator::make($input, self::manualRules())->validate();
        $provider = $this->providerFor($providerId, $account);

        $shipment = DB::transaction(function () use ($order, $input, $admin, $provider) {
            $locked = $this->orders->lock($order);

            if (! in_array($locked->status, [OrderStatus::Confirmed, OrderStatus::Shipped], true)) {
                throw CourierException::orderNotBookable(strtolower($locked->status->label()));
            }

            /** @var CourierShipment|null $existing */
            $existing = CourierShipment::query()
                ->where('order_id', $locked->id)
                ->where('provider', $provider->id())
                ->lockForUpdate()
                ->first();

            if ($existing?->status === ShipmentStatus::Booked) {
                throw CourierException::alreadyBooked();
            }

            if ($existing?->isBookingInProgress(self::BOOKING_TIMEOUT_SECONDS)) {
                throw CourierException::inProgress();
            }

            $shipment = $existing ?? new CourierShipment(['order_id' => $locked->id, 'provider' => $provider->id()]);
            $courierStatus = CourierStatus::normalize($input['courier_status'] ?? null);

            $shipment->fill([
                'courier_account_id' => $provider->account()?->id,
                'invoice' => $locked->order_number,
                'status' => ShipmentStatus::Manual,
                'consignment_id' => trim($input['consignment_id']),
                'tracking_code' => trim($input['tracking_code']),
                'courier_status' => $courierStatus,
                'cod_amount' => $this->outstanding($locked)->toDecimal(),
                'request_payload' => [
                    'manual' => true,
                    'entered_by_admin_id' => $admin?->id,
                    'note' => $input['note'] ?? null,
                ],
                'response_payload' => null,
                'last_error' => null,
                'booked_at' => now(),
            ]);
            $shipment->save();

            $this->mapper->log($shipment, $courierStatus, StatusLogSource::Manual, trim('Consignment entered manually'.($admin ? " by {$admin->name}" : '').'. '.($input['note'] ?? '')));

            return $shipment;
        });

        if (($input['mark_shipped'] ?? false) == true) {
            $this->markShipped($order, $admin, "Courier consignment {$shipment->consignment_id} entered manually");
        }

        return $shipment->refresh();
    }

    /**
     * Ask the courier for the current status and apply it. API failures are logged on the shipment
     * (a status log row) and returned, never thrown.
     *
     * @throws CourierException no consignment / not configured
     */
    public function syncStatus(CourierShipment $shipment): StatusResult
    {
        if (! $shipment->status->hasConsignment() && $shipment->status !== ShipmentStatus::Cancelled) {
            throw CourierException::noConsignment();
        }

        if (blank($shipment->consignment_id) && blank($shipment->tracking_code)) {
            throw CourierException::noConsignment();
        }

        $provider = $this->couriers->forShipment($shipment);

        if (! $provider->isConfigured()) {
            throw CourierException::notConfigured($provider->label());
        }

        $result = $provider->status($shipment);

        if (! $result->successful) {
            $this->mapper->log($shipment, null, StatusLogSource::Api, 'Status check failed: '.$result->error, $result->response);
            $shipment->forceFill(['last_synced_at' => now()])->save();

            return $result;
        }

        $this->mapper->apply($shipment, $result->status, StatusLogSource::Api, 'Status check', $result->response);

        return $result;
    }

    /**
     * A Steadfast webhook (already authenticated). Returns the shipment, or null when it is not ours.
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleWebhook(array $payload, ?string $providerId = null, ?CourierAccount $account = null): ?CourierShipment
    {
        $driver = $account?->driver ?? $providerId ?? $this->couriers->defaultId();
        $shipment = $this->findForWebhook($driver, $payload, $account);

        if ($shipment === null) {
            return null;
        }

        $type = is_string($payload['notification_type'] ?? null) ? $payload['notification_type'] : 'delivery_status';
        $status = is_scalar($payload['status'] ?? null) ? (string) $payload['status'] : null;

        // Notifications other than a status change (e.g. a return list or a payout) are kept as history only.
        if (! in_array($type, ['delivery_status', 'tracking_update'], true)) {
            $message = is_scalar($payload['tracking_message'] ?? $payload['message'] ?? null) ? (string) ($payload['tracking_message'] ?? $payload['message']) : Str::headline($type);
            $this->mapper->log($shipment, $shipment->courier_status, StatusLogSource::Webhook, Str::headline($type).': '.$message, $payload);

            return $shipment->refresh();
        }

        if ($type === 'tracking_update') {
            $message = is_scalar($payload['tracking_message'] ?? null) ? (string) $payload['tracking_message'] : 'Tracking update';
            $this->mapper->log($shipment, $status ?? $shipment->courier_status, StatusLogSource::Webhook, $message, $payload);
            $shipment->forceFill(['last_synced_at' => now()])->save();

            return $shipment->refresh();
        }

        return $this->mapper->apply($shipment, $status, StatusLogSource::Webhook, 'Webhook: delivery status', $payload);
    }

    /**
     * Book many confirmed orders in one courier request (Steadfast: up to 500).
     *
     * Each order gets its (order, provider) row in status "booking" under its own lock first, exactly like
     * book(); orders that are already booked, in flight, cancelled by the courier, not confirmed, or whose
     * details the courier would reject are skipped with a reason. The reply is matched back by invoice:
     * every row becomes booked or failed on its own. A failed row can be retried from the order page.
     *
     * @param  iterable<Order>  $orders
     *
     * @throws CourierException not configured / the driver cannot bulk book
     */
    public function bulkBook(iterable $orders, CourierAccount $account, ?Admin $admin = null, bool $markShipped = false): BulkBookingResult
    {
        $provider = $this->couriers->forAccount($account);

        if (! $provider instanceof BulkBooking) {
            throw new CourierException(__('courier::accounts.errors.unsupported'), 422);
        }

        if (! $provider->isEnabled() || ! $provider->isConfigured()) {
            throw CourierException::notConfigured($provider->label());
        }

        $result = new BulkBookingResult;
        /** @var array<string, array{0: CourierShipment, 1: array<string, mixed>, 2: Order}> $prepared invoice => row */
        $prepared = [];

        foreach ($orders as $order) {
            if (count($prepared) >= $provider->bulkLimit()) {
                $result->skip($order->order_number, __('courier::accounts.bulk.over_limit', ['limit' => $provider->bulkLimit()]));

                continue;
            }

            try {
                $row = DB::transaction(function () use ($order, $provider) {
                    $locked = $this->orders->lock($order);

                    /** @var CourierShipment|null $existing */
                    $existing = CourierShipment::query()->where('order_id', $locked->id)->where('provider', $provider->id())->lockForUpdate()->first();

                    if ($existing !== null && $existing->status->hasConsignment()) {
                        throw new CourierException(__('courier::accounts.bulk.already_booked', ['consignment' => $existing->consignment_id]), 409);
                    }

                    if ($existing?->isBookingInProgress(self::BOOKING_TIMEOUT_SECONDS)) {
                        throw CourierException::inProgress();
                    }

                    if ($existing?->status === ShipmentStatus::Cancelled) {
                        throw CourierException::cancelledByCourier();
                    }

                    if ($locked->status !== OrderStatus::Confirmed) {
                        throw CourierException::orderNotBookable(strtolower($locked->status->label()));
                    }

                    $data = $this->bookingData($locked);
                    $shipment = $existing ?? new CourierShipment(['order_id' => $locked->id, 'provider' => $provider->id()]);
                    $shipment->fill([
                        'courier_account_id' => $provider->account()?->id,
                        'invoice' => $data['invoice'],
                        'status' => ShipmentStatus::Booking,
                        'cod_amount' => $data['cod_amount'],
                        'last_error' => null,
                        'request_payload' => ['fields' => $data, 'bulk' => true],
                    ]);
                    $shipment->attempts = min(255, (int) $shipment->attempts + 1);
                    $shipment->updated_at = now();
                    $shipment->save();

                    return [$shipment, $data, $locked];
                });
            } catch (CourierException $e) {
                $result->skip($order->order_number, $e->getMessage());

                continue;
            } catch (ValidationException $e) {
                $result->skip($order->order_number, $e->validator->errors()->first());

                continue;
            }

            $prepared[$row[1]['invoice']] = $row;
        }

        if ($prepared === []) {
            return $result;
        }

        try {
            $reply = $provider->bulkBook(array_values(array_map(fn (array $row) => $row[1], $prepared)));
        } catch (Throwable $e) {
            Log::error('Courier bulk booking crashed.', ['provider' => $provider->id(), 'exception' => $e::class]);
            $reply = new CourierReply(false, null, null, __('courier::courier.errors.booking_crashed'));
        }

        $rows = $reply->ok ? $this->bulkRows($reply->payload()) : [];

        foreach ($prepared as $invoice => [$shipment, $data, $order]) {
            $row = $rows[$invoice] ?? null;
            $consignment = is_array($row) && is_scalar($row['consignment_id'] ?? null) && (string) $row['consignment_id'] !== '' ? (string) $row['consignment_id'] : null;
            $request = ['bulk' => true, 'body' => $data];

            if (! $reply->ok) {
                $booking = BookingResult::failure((string) $reply->error, $request, $reply->data);
            } elseif ($consignment === null) {
                $booking = BookingResult::failure($this->bulkRowError($row), $request, is_array($row) ? $row : null);
            } else {
                $tracking = $row['tracking_code'] ?? null;
                $booking = BookingResult::success(
                    $consignment,
                    is_scalar($tracking) && (string) $tracking !== '' ? (string) $tracking : null,
                    CourierStatus::normalize(is_scalar($row['status'] ?? null) && ! in_array($row['status'], ['success', 'error'], true) ? $row['status'] : 'in_review'),
                    $request,
                    $row,
                );
            }

            $stored = $this->storeBookingResult($shipment, $booking);

            if ($booking->successful) {
                $result->booked($stored);

                if ($markShipped) {
                    $this->markShipped($order, $admin, "Sent to {$provider->label()} in bulk (consignment {$stored->consignment_id})");
                }
            } else {
                $result->fail($invoice, (string) $booking->error);
            }
        }

        return $result;
    }

    /**
     * Index a bulk reply by invoice. Accepts a list of rows, or an object keyed by anything.
     *
     * @param  array<int|string, mixed>  $payload
     * @return array<string, array<string, mixed>>
     */
    private function bulkRows(array $payload): array
    {
        $rows = [];

        foreach ($payload as $row) {
            if (is_array($row) && is_scalar($row['invoice'] ?? null)) {
                $rows[(string) $row['invoice']] = $row;
            }
        }

        return $rows;
    }

    /** @param  array<string, mixed>|null  $row */
    private function bulkRowError(?array $row): string
    {
        if ($row === null) {
            return __('courier::accounts.bulk.no_result');
        }

        foreach (['error', 'message', 'errors', 'status'] as $key) {
            $value = $row[$key] ?? null;

            if (is_array($value)) {
                $value = collect($value)->flatten()->first(fn ($v) => is_string($v) && $v !== '');
            }

            if (is_string($value) && $value !== '' && $value !== 'success') {
                return Str::limit(strip_tags($value), 200);
            }
        }

        return __('courier::accounts.bulk.no_result');
    }

    /**
     * The fields sent to the courier: the order snapshot, the admin's overrides, COD = what is still
     * unpaid (0 when fully paid online).
     *
     * @param  array<string, mixed>  $overrides  validated
     * @return array{invoice: string, recipient_name: string, recipient_phone: string, recipient_address: string, cod_amount: string, note: ?string, admin_note: ?string}
     */
    public function bookingData(Order $order, array $overrides = []): array
    {
        $phone = (string) ($overrides['recipient_phone'] ?? $order->customer_phone);
        $adminNote = isset($overrides['note']) && trim((string) $overrides['note']) !== '' ? trim((string) $overrides['note']) : null;

        $data = [
            'invoice' => $order->order_number,
            'recipient_name' => trim((string) ($overrides['recipient_name'] ?? $order->customer_name)),
            'recipient_phone' => PhoneNormalizer::normalize($phone) ?? $phone,
            'recipient_address' => trim((string) ($overrides['recipient_address'] ?? $order->customer_address)),
            'cod_amount' => isset($overrides['cod_amount'])
                ? Money::of($overrides['cod_amount'])->toDecimal()
                : $this->outstanding($order)->toDecimal(),
            'note' => $this->note($order->customer_note, $adminNote),
            'admin_note' => $adminNote,
        ];

        // The final values must satisfy the courier's limits (e.g. a long order address must be shortened).
        Validator::make($data, [
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'regex:'.PhoneNormalizer::PATTERN],
            'recipient_address' => ['required', 'string', 'max:250'],
        ], [
            'recipient_address.max' => __('courier::courier.validation.address_too_long'),
            'recipient_phone.regex' => __('courier::courier.validation.phone_format'),
        ])->validate();

        return $data;
    }

    /** grand_total − paid_amount, never negative. */
    public function outstanding(Order $order): Money
    {
        return Money::of($order->grand_total)->subtract($order->paid_amount ?? '0')->max(Money::zero());
    }

    private function storeBookingResult(CourierShipment $shipment, BookingResult $result): CourierShipment
    {
        return DB::transaction(function () use ($shipment, $result) {
            // What was sent (redacted) plus the validated fields, so a retry can reuse the admin's edits.
            $request = $result->request + ['fields' => (array) ($shipment->request_payload['fields'] ?? [])];

            if ($result->successful) {
                $shipment->fill([
                    'status' => ShipmentStatus::Booked,
                    'consignment_id' => $result->consignmentId,
                    'tracking_code' => $result->trackingCode,
                    'courier_status' => $result->courierStatus,
                    'request_payload' => $request,
                    'response_payload' => $result->response,
                    'last_error' => null,
                    'booked_at' => now(),
                    'last_synced_at' => now(),
                ])->save();

                $this->mapper->log($shipment, $result->courierStatus, StatusLogSource::Api, "Booked (consignment {$result->consignmentId}, attempt {$shipment->attempts})", $result->response);
            } else {
                $shipment->fill([
                    'status' => ShipmentStatus::Failed,
                    'request_payload' => $request,
                    'response_payload' => $result->response,
                    'last_error' => Str::limit((string) $result->error, 500),
                ])->save();

                $this->mapper->log($shipment, null, StatusLogSource::Api, "Booking failed (attempt {$shipment->attempts}): {$result->error}", $result->response);
            }

            return $shipment->refresh();
        });
    }

    private function markShipped(Order $order, ?Admin $admin, string $note): void
    {
        $order->refresh();

        if ($order->status !== OrderStatus::Confirmed) {
            return;
        }

        try {
            $this->stateMachine->transition($order, OrderStatus::Shipped, $admin ? Actor::admin($admin) : Actor::system(), $note);
        } catch (InvalidOrderTransition $e) {
            Log::info('Could not mark the order shipped after booking.', ['order_id' => $order->id, 'reason' => $e->getMessage()]);
        }
    }

    private function note(?string $deliveryInstructions, ?string $adminNote): ?string
    {
        $parts = array_values(array_filter([
            $deliveryInstructions !== null ? trim($deliveryInstructions) : null,
            $adminNote,
        ], fn ($p) => $p !== null && $p !== ''));

        return $parts === [] ? null : Str::limit(implode(' | ', $parts), 500, '');
    }

    /**
     * A webhook authenticated with an account's token only touches that account's shipments (and the
     * older ones booked before accounts existed, which have no account).
     *
     * @param  array<string, mixed>  $payload
     */
    private function findForWebhook(string $provider, array $payload, ?CourierAccount $account = null): ?CourierShipment
    {
        $consignment = is_scalar($payload['consignment_id'] ?? null) ? trim((string) $payload['consignment_id']) : '';
        $invoice = is_scalar($payload['invoice'] ?? null) ? trim((string) $payload['invoice']) : '';

        $query = fn () => CourierShipment::query()->provider($provider)
            ->when($account !== null && ! $account->isLegacy(), fn ($q) => $q->where(fn ($q) => $q
                ->where('courier_account_id', $account->id)->orWhereNull('courier_account_id')));

        if ($consignment !== '') {
            $found = $query()->where('consignment_id', $consignment)->first();
            if ($found !== null) {
                return $found;
            }
        }

        if ($invoice !== '') {
            return $query()->where('invoice', $invoice)->first();
        }

        return null;
    }

    private function providerFor(?string $providerId, ?CourierAccount $account): CourierProvider
    {
        return $account !== null ? $this->couriers->forAccount($account) : $this->couriers->provider($providerId);
    }
}
