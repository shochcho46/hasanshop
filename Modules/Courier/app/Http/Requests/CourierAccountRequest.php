<?php

namespace Modules\Courier\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Services\CourierManager;

/**
 * Add / edit a courier account. Secrets (api_key, secret_key, webhook_token) are required when adding;
 * when editing, an empty value keeps the saved one. Access: route middleware permission:settings.edit,admin.
 */
class CourierAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    private function editing(): bool
    {
        return $this->route('account') instanceof CourierAccount;
    }

    public function rules(): array
    {
        $secret = $this->editing() ? 'nullable' : 'required';

        return [
            'driver' => [$this->editing() ? 'prohibited' : 'required', Rule::in(array_keys(CourierManager::DRIVERS))],
            'name' => ['required', 'string', 'max:100'],
            'api_key' => [$secret, 'string', 'max:255'],
            'secret_key' => [$secret, 'string', 'max:255'],
            'base_url' => ['nullable', 'url:https', 'max:255'],
            'webhook_token' => ['nullable', 'string', 'min:16', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'is_default' => ['sometimes', 'boolean'],
            'pickup_name' => ['nullable', 'string', 'max:100'],
            'pickup_phone' => ['nullable', 'string', 'max:20'],
            'pickup_address' => ['nullable', 'string', 'max:250'],
        ];
    }

    public function attributes(): array
    {
        return [
            'driver' => __('courier::accounts.accounts.driver'),
            'name' => __('courier::accounts.accounts.name'),
            'api_key' => __('courier::accounts.form.api_key'),
            'secret_key' => __('courier::accounts.form.secret_key'),
            'base_url' => __('courier::accounts.form.base_url'),
            'webhook_token' => __('courier::accounts.form.webhook_token'),
            'pickup_name' => __('courier::accounts.form.pickup_name'),
            'pickup_phone' => __('courier::accounts.form.pickup_phone'),
            'pickup_address' => __('courier::accounts.form.pickup_address'),
        ];
    }

    /** @return array<string, mixed> */
    public function accountData(): array
    {
        $data = $this->validated();
        $data['is_active'] = $this->boolean('is_active');
        $data['is_default'] = $this->boolean('is_default');

        if ($this->editing()) {
            unset($data['driver']);
        }

        return $data;
    }
}
