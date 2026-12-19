<?php

namespace Modules\Role\Http\Requests;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / update a back-office admin (guard "admin"). The phone is normalised the same way the
 * admin login normalises it (validationMobileNumber, BD), so the unique check and sign-in agree.
 * The password is required on create and optional on update (empty keeps the current one).
 */
class AdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route is protected by permission:roles.manage,admin
    }

    protected function prepareForValidation(): void
    {
        $phone = trim((string) $this->input('phone', ''));

        $this->merge([
            'name' => trim((string) $this->input('name', '')),
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'phone' => $phone === '' ? '' : (validationMobileNumber($phone, 'BD') ?? $phone),
        ]);
    }

    public function rules(): array
    {
        /** @var Admin|null $admin */
        $admin = $this->route('admin');
        $creating = $admin === null;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('admins', 'email')->ignore($admin?->getKey())],
            'phone' => ['required', 'string', 'regex:/^01[3-9]\d{8}$/', Rule::unique('admins', 'phone')->ignore($admin?->getKey())],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'min:8', 'max:190', 'confirmed'],
            'role' => ['nullable', 'string', Rule::exists(config('permission.table_names.roles', 'roles'), 'name')->where('guard_name', 'admin')],
            'status' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => __('role::admins.phone_format'),
        ];
    }
}
