<?php

namespace Modules\Courier\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Courier\Services\CourierAccountService;
use Modules\Courier\Services\ShipmentService;

/**
 * POST /webhooks/steadfast (public: no login, no CSRF; api middleware group).
 *
 * Steadfast sends "Authorization: Bearer {token}". The token must equal the webhook token of an active
 * Steadfast courier account (Admin → Courier → Accounts), or the legacy Settings → Courier webhook token.
 * Compared with hash_equals. An account token scopes the update to that account's shipments.
 *
 * Always answers {"status":"success"} for anything it accepted, including parcels this store does not
 * track and notification types it only records, so Steadfast never treats them as failed deliveries.
 */
class SteadfastWebhookController extends Controller
{
    private const STATUS_TYPES = ['delivery_status', 'tracking_update'];

    public function __invoke(Request $request, ShipmentService $shipments, CourierAccountService $accounts): JsonResponse
    {
        $given = $request->bearerToken();
        $account = $accounts->forWebhookToken($given);

        if ($account === null && ! $this->matchesLegacyToken($given)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized.'], 401);
        }

        // Steadfast posts JSON; accept form-encoded bodies too so a content-type change never breaks updates.
        $payload = $request->isJson() ? $request->json()->all() : $request->post();

        if (! is_array($payload)) {
            return response()->json(['status' => 'error', 'message' => 'consignment_id or invoice is required.'], 422);
        }

        $type = is_string($payload['notification_type'] ?? null) ? $payload['notification_type'] : 'delivery_status';
        $hasParcel = filled($payload['consignment_id'] ?? null) || filled($payload['invoice'] ?? null);

        if (! $hasParcel) {
            if (! in_array($type, self::STATUS_TYPES, true)) {
                // e.g. a return list accepted or a payout made: account-level news, nothing to update.
                Log::info('Steadfast webhook notification recorded.', ['notification_type' => $type, 'account_id' => $account?->id]);

                return $this->received();
            }

            return response()->json(['status' => 'error', 'message' => 'consignment_id or invoice is required.'], 422);
        }

        $shipment = $shipments->handleWebhook($payload, null, $account);

        if ($shipment === null) {
            Log::info('Steadfast webhook for an unknown consignment.', [
                'consignment_id' => is_scalar($payload['consignment_id'] ?? null) ? (string) $payload['consignment_id'] : null,
                'invoice' => is_scalar($payload['invoice'] ?? null) ? (string) $payload['invoice'] : null,
                'account_id' => $account?->id,
            ]);

            // Steadfast notifies for every parcel on the merchant account (including ones booked directly in
            // its panel, and its own test calls). Acknowledge them so Steadfast does not treat them as failures.
            return response()->json(['status' => 'success', 'message' => 'Webhook received. Consignment is not tracked by this store.']);
        }

        return $this->received();
    }

    private function matchesLegacyToken(?string $given): bool
    {
        $expected = setting('courier.webhook_token');

        return is_string($expected) && $expected !== '' && is_string($given) && $given !== '' && hash_equals($expected, $given);
    }

    private function received(): JsonResponse
    {
        return response()->json(['status' => 'success', 'message' => 'Webhook received successfully.']);
    }
}
