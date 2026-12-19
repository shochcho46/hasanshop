<?php

namespace Modules\Role\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / update an admin-guard permission. Uniqueness is checked against the permissions table
 * (scoped to guard "admin"), ignoring the current row on update.
 */
class PermissionRequest extends FormRequest
{
    public const GUARD = 'admin';

    public function authorize(): bool
    {
        return true; // route is protected by permission:roles.manage,admin
    }

    public function rules(): array
    {
        $permission = $this->route('permission');

        return [
            'name' => [
                'required', 'string', 'max:125',
                Rule::unique(config('permission.table_names.permissions', 'permissions'), 'name')
                    ->where('guard_name', self::GUARD)
                    ->ignore($permission?->getKey()),
            ],
        ];
    }
}
