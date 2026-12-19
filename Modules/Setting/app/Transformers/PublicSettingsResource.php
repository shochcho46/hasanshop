<?php

namespace Modules\Setting\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * GET api/v1/settings/public payload: SettingService::publicSettings() (store info, currency, social,
 * hero, checkout flags, delivery rules) plus the payment methods that checkout will accept right now
 * and the delivery zones. Built from an allow-list, so secrets (gateway / courier keys, webhook token,
 * notification addresses) can never appear.
 *
 * @property array{settings: array<string, mixed>, payment_methods: array<string, string>, zones: array<string, array{label: string, fee: string}>} $resource
 */
class PublicSettingsResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $settings = $this->resource['settings'];

        foreach (['logo_url', 'favicon_url'] as $key) {
            $settings['store'][$key] = $settings['store'][$key] !== null ? url($settings['store'][$key]) : null;
        }
        $settings['hero']['image_url'] = $settings['hero']['image_url'] !== null ? url($settings['hero']['image_url']) : null;

        $methods = [];
        foreach ($this->resource['payment_methods'] as $id => $label) {
            $methods[] = ['id' => $id, 'label' => $label];
        }

        $zones = [];
        foreach ($this->resource['zones'] as $id => $zone) {
            $zones[] = ['id' => $id, 'label' => $zone['label'], 'fee' => $zone['fee']];
        }

        $settings['payment_methods']['available'] = $methods;
        $settings['delivery']['zones'] = $zones;
        $settings['maintenance'] = ($settings['store']['site_status'] ?? 'live') === 'maintenance';

        return $settings;
    }
}
