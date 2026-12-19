<?php

namespace Modules\Role\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create / update an admin-guard role. Uniqueness is scoped to guard "admin" (roles are unique per name+guard).
 */
class RoleRequest extends FormRequest
{
    public const GUARD = 'admin';

    public function authorize(): bool
    {
        return true; // route is protected by permission:roles.manage,admin
    }

    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => [
                'required', 'string', 'max:125',
                Rule::unique(config('permission.table_names.roles', 'roles'), 'name')
                    ->where('guard_name', self::GUARD)
                    ->ignore($role?->getKey()),
            ],
        ];
    }
}
