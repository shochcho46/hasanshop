<?php

namespace Modules\User\Transformers;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\User\Models\CustomerAddress;

/**
 * A customer's saved address (returned to its owner only).
 *
 * @mixin CustomerAddress
 */
class AddressResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        /** @var CustomerAddress $address */
        $address = $this->resource;

        return [
            'id' => $address->id,
            'label' => $address->label,
            'label_text' => $address->labelText(),
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'address_line' => $address->address_line,
            'area' => $address->area,
            'city' => $address->city,
            'zone' => $address->zone,
            'zone_label' => $address->zoneLabel(),
            'full_address' => $address->fullAddress(),
            'is_default' => (bool) $address->is_default,
            'created_at' => $address->created_at?->toIso8601String(),
            'updated_at' => $address->updated_at?->toIso8601String(),
        ];
    }
}
