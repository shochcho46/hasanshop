<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Courier\Enums\ShipmentStatus;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Http\Requests\ShipmentFilterRequest;
use Modules\Courier\Models\CourierShipment;
use Modules\Courier\Models\CourierStatusLog;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Services\ShipmentService;
use Modules\Courier\Support\CourierStatus;
use Modules\Courier\Support\Redactor;

/** admin/courier: the shipments table, the response viewer and "refresh status". */
class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipments,
        private readonly CourierManager $couriers,
    ) {}

    public function index(ShipmentFilterRequest $request): View
    {
        $filters = $request->validated();

        $shipments = CourierShipment::query()
            ->with('order:id,order_number,customer_name,status,grand_total')
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $term = trim($term);
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn (Builder $w) => $w
                    ->where('invoice', 'like', $like)
                    ->orWhere('consignment_id', $term)
                    ->orWhere('tracking_code', $term));
            })
            ->when($filters['status'] ?? null, fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['courier_status'] ?? null, fn (Builder $q, string $status) => $q->where('courier_status', CourierStatus::normalize($status)))
            ->when($filters['from'] ?? null, fn (Builder $q, string $from) => $q->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $q, string $to) => $q->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $counts = CourierShipment::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $courierStatuses = CourierShipment::query()->whereNotNull('courier_status')->distinct()->orderBy('courier_status')->pluck('courier_status')
            ->merge(array_keys(CourierStatus::LABELS))->unique()->sort()->values();

        return view('courier::admin.shipments.index', [
            'shipments' => $shipments,
            'filters' => $filters,
            'counts' => $counts,
            'statusOptions' => ShipmentStatus::options(),
            'courierStatuses' => $courierStatuses,
            'provider' => $this->couriers->provider(),
            'ready' => $this->couriers->isReady(),
        ]);
    }

    /** The view-response modal's data (JSON) or a plain page; secrets are redacted. */
    public function show(Request $request, CourierShipment $shipment): View|JsonResponse
    {
        $shipment->load(['order:id,order_number', 'logs']);
        $secrets = $this->secrets($shipment);

        $data = [
            'id' => $shipment->id,
            'order_number' => $shipment->order?->order_number,
            'status' => $shipment->status->label(),
            'courier_status' => $shipment->courierStatusLabel(),
            'request' => $shipment->request_payload !== null ? Redactor::redact($shipment->request_payload, $secrets) : null,
            'response' => $shipment->response_payload !== null ? Redactor::redact($shipment->response_payload, $secrets) : null,
            'logs' => $shipment->logs->take(50)->map(fn (CourierStatusLog $log) => [
                'at' => $log->created_at?->toDateTimeString(),
                'source' => $log->source->label(),
                'status' => $log->status,
                'message' => $log->message,
            ])->values()->all(),
        ];

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $data]);
        }

        return view('courier::admin.shipments.show', ['shipment' => $shipment, 'data' => $data]);
    }

    public function refresh(CourierShipment $shipment): RedirectResponse
    {
        try {
            $result = $this->shipments->syncStatus($shipment);
        } catch (CourierException $e) {
            return back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        if (! $result->successful) {
            return back()->with(['message' => (string) $result->error, 'alert-type' => 'error']);
        }

        return back()->with([
            'message' => __('courier::courier.flash.status_refreshed', ['status' => CourierStatus::label($result->status)]),
            'alert-type' => 'success',
        ]);
    }

    /** @return list<string|null> */
    private function secrets(CourierShipment $shipment): array
    {
        $account = $shipment->courier_account_id !== null ? $shipment->account()->first() : null;

        return array_values(array_filter([
            setting('courier.steadfast_api_key'),
            setting('courier.steadfast_secret_key'),
            setting('courier.webhook_token'),
            $account?->credential('api_key'),
            $account?->credential('secret_key'),
            $account?->webhook_token,
        ], fn ($v) => is_string($v) && $v !== ''));
    }
}
