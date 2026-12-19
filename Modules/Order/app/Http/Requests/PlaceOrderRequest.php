<?php

namespace Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Order\Contracts\PaymentMethodResolver;
use Modules\Order\DataTransferObjects\CheckoutData;
use Modules\Order\Models\Order;
use Modules\Order\Services\DeliveryFeeService;
use Modules\User\Rules\BdMobileNumber;

/**
 * Checkout needs name, mobile and address only. Prices are never accepted: CheckoutService re-prices
 * from the products table.
 */
class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $fees = app(DeliveryFeeService::class);
        $methods = array_keys(app(PaymentMethodResolver::class)->available());

        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'max:20', new BdMobileNumber],
            'address' => ['required', 'string', 'max:500'],
            'zone' => [$fees->locationBased() ? 'required' : 'nullable', 'string', Rule::in(array_keys(Order::ZONES))],
            'payment_method' => ['required', 'string', Rule::in($methods)],
            'note' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'min:16', 'max:64', 'regex:/^[A-Za-z0-9\-_]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'payment_method.in' => __('order::checkout.method_unavailable'),
            'zone.required' => __('order::checkout.choose_zone'),
            'idempotency_key.*' => __('order::checkout.form_expired'),
        ];
    }

    public function attributes(): array
    {
        return ['phone' => __('order::checkout.attributes.phone'), 'zone' => __('order::checkout.attributes.zone')];
    }

    public function toCheckoutData(): CheckoutData
    {
        return CheckoutData::fromArray($this->validated(), $this->ip(), $this->userAgent());
    }
}
