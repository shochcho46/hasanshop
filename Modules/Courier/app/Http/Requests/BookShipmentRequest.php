<?php

namespace Modules\Courier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Services\ShipmentService;

/**
 * "Send to Steadfast" from the order panel. Every field is optional: missing ones come from the order
 * snapshot. Access: route middleware permission:courier.book,admin.
 */
class BookShipmentRequest extends FormRequest
{
    protected $errorBag = 'courier';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Empty inputs mean "use the order's value".
        $this->replace(collect($this->all())
            ->reject(fn ($value, $key) => in_array($key, ['recipient_name', 'recipient_phone', 'recipient_address', 'cod_amount'], true) && ($value === null || $value === ''))
            ->all());
    }

    public function rules(): array
    {
        return ShipmentService::overrideRules() + [
            'courier_account_id' => ['nullable', 'integer', Rule::exists('courier_accounts', 'id')->where('is_active', true)],
        ];
    }

    /** The courier account the admin chose (null = the default account). */
    public function account(): ?CourierAccount
    {
        $id = $this->validated('courier_account_id');

        return $id ? CourierAccount::query()->find((int) $id) : null;
    }

    public function attributes(): array
    {
        return [
            'recipient_name' => __('courier::courier.attributes.recipient_name'),
            'recipient_phone' => __('courier::courier.attributes.recipient_phone'),
            'recipient_address' => __('courier::courier.attributes.recipient_address'),
            'cod_amount' => __('courier::courier.attributes.cod_amount'),
        ];
    }

    public function messages(): array
    {
        return ['cod_amount.regex' => __('courier::courier.validation.cod_format')];
    }

    /** @return array<string, mixed> */
    public function overrides(): array
    {
        $data = $this->validated();
        $data['mark_shipped'] = $this->boolean('mark_shipped');

        return $data;
    }
}
