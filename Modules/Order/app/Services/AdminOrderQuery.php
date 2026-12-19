<?php

namespace Modules\Order\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

/**
 * Builds the admin order list query from validated filters (phase 08). Shared by the list page,
 * its status-tab counts and the CSV export so they always agree.
 *
 * Filters: status, q (order number / name / phone), payment_method, payment_status, from_date, to_date
 * (on created_at), ids (bulk selection, export only).
 */
class AdminOrderQuery
{
    /** @param  array<string, mixed>  $filters */
    public function build(array $filters, bool $withStatus = true): Builder
    {
        $query = Order::query();

        if ($withStatus && ! empty($filters['status']) && OrderStatus::tryFrom((string) $filters['status']) !== null) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['q'])) {
            $this->search($query, (string) $filters['q']);
        }

        if (! empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (! empty($filters['payment_status'])) {
            $query->where('payment_status', $filters['payment_status']);
        }

        if (! empty($filters['from_date'])) {
            $query->where('created_at', '>=', Carbon::parse($filters['from_date'])->startOfDay());
        }

        if (! empty($filters['to_date'])) {
            $query->where('created_at', '<=', Carbon::parse($filters['to_date'])->endOfDay());
        }

        if (! empty($filters['ids']) && is_array($filters['ids'])) {
            $query->whereKey(array_map('intval', $filters['ids']));
        }

        return $query;
    }

    /**
     * Counts per status for the tabs, under every filter except the status itself.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, int> 'all' plus one entry per OrderStatus value
     */
    public function statusCounts(array $filters): array
    {
        $rows = $this->build($filters, false)->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $counts = ['all' => 0];
        foreach (OrderStatus::cases() as $status) {
            $counts[$status->value] = (int) ($rows[$status->value] ?? 0);
            $counts['all'] += $counts[$status->value];
        }

        return $counts;
    }

    /** Order number, customer name, or phone (any format: +880…, 01…, or a partial number). */
    private function search(Builder $query, string $term): void
    {
        $term = trim($term);
        $like = '%'.addcslashes($term, '%_\\').'%';

        $digits = preg_replace('/\D+/', '', $term) ?? '';
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 2); // 8801712… → 01712…
        }

        $query->where(function (Builder $q) use ($term, $like, $digits) {
            $q->where('order_number', 'like', '%'.addcslashes(strtoupper($term), '%_\\').'%')
                ->orWhere('customer_name', 'like', $like);

            if (strlen($digits) >= 3) {
                $q->orWhere('customer_phone', 'like', '%'.$digits.'%');
            }
        });
    }
}
