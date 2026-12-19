<?php

namespace Modules\Courier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Services\ShipmentService;

/** Manual consignment entry (API unavailable). Access: permission:courier.book,admin. */
class ManualShipmentRequest extends FormRequest
{
    protected $errorBag = 'courier';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ShipmentService::manualRules() + [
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
            'consignment_id' => __('courier::courier.attributes.consignment_id'),
            'tracking_code' => __('courier::courier.attributes.tracking_code'),
            'courier_status' => __('courier::courier.attributes.courier_status'),
        ];
    }

    /** @return array<string, mixed> */
    public function entry(): array
    {
        $data = $this->validated();
        $data['mark_shipped'] = $this->boolean('mark_shipped');

        return $data;
    }
}
