<?php

namespace Modules\Order\Http\Requests\Api;

use Modules\Order\Http\Requests\PlaceOrderRequest;

/**
 * POST api/v1/checkout: name, phone, address, zone (required when location fees are on),
 * payment_method, note. The idempotency key comes from the Idempotency-Key header or the
 * idempotency_key body field (the header wins). Prices are never accepted.
 */
class ApiCheckoutRequest extends PlaceOrderRequest
{
    public const IDEMPOTENCY_HEADER = 'Idempotency-Key';

    protected function prepareForValidation(): void
    {
        $header = $this->header(self::IDEMPOTENCY_HEADER);

        if (is_string($header) && trim($header) !== '') {
            $this->merge(['idempotency_key' => trim($header)]);
        }
    }

    public function messages(): array
    {
        return [
            'idempotency_key.required' => __('order::checkout.idempotency_required'),
            'idempotency_key.*' => __('order::checkout.idempotency_invalid'),
        ] + parent::messages();
    }
}
