<?php

namespace Modules\Order\Services;

use App\Support\Money;
use Modules\Cart\Contracts\DeliveryQuoter;
use Modules\Order\Models\Order;
use Modules\Setting\Services\SettingService;

/**
 * Delivery fee rules (settings group "delivery"), applied in this order:
 *  1. free_delivery_threshold set and items total >= threshold → 0
 *  2. location_based_enabled → inside_dhaka_fee / outside_dhaka_fee by zone (no zone → default_fee)
 *  3. otherwise default_fee
 *
 * Bound as the Cart module's DeliveryQuoter so the cart estimate and checkout always agree. The fee is
 * snapshotted on orders.delivery_fee at checkout; changing settings never changes existing orders.
 */
class DeliveryFeeService implements DeliveryQuoter
{
    public function __construct(private readonly SettingService $settings) {}

    public function quote(Money $itemsTotal, ?string $zone = null): Money
    {
        $threshold = $this->freeThreshold();

        if ($threshold !== null && $itemsTotal->greaterThanOrEqual($threshold)) {
            return Money::zero();
        }

        if ($this->locationBased() && $zone !== null && array_key_exists($zone, Order::ZONES)) {
            return Money::from($this->settings->get("delivery.{$zone}_fee"));
        }

        return $this->defaultFee();
    }

    public function locationBased(): bool
    {
        return (bool) $this->settings->get('delivery.location_based_enabled', false);
    }

    public function defaultFee(): Money
    {
        return Money::from($this->settings->get('delivery.default_fee', '80.00'));
    }

    public function freeThreshold(): ?Money
    {
        $threshold = $this->settings->get('delivery.free_delivery_threshold');

        return $threshold === null || $threshold === '' ? null : Money::of((string) $threshold);
    }

    /**
     * Zone options for the checkout form; empty when location-based fees are off (no zone select).
     *
     * @return array<string, array{label: string, fee: string}>
     */
    public function zones(): array
    {
        if (! $this->locationBased()) {
            return [];
        }

        $zones = [];
        foreach (array_keys(Order::ZONES) as $key) {
            $zones[$key] = [
                'label' => __('order::order.zones.'.$key),
                'fee' => Money::from($this->settings->get("delivery.{$key}_fee"))->toDecimal(),
            ];
        }

        return $zones;
    }

    public function isValidZone(?string $zone): bool
    {
        return $zone !== null && array_key_exists($zone, Order::ZONES);
    }
}
