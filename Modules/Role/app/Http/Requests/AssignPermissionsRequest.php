<?php

namespace Modules\Role\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignPermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route is protected by permission:roles.manage,admin
    }

    public function rules(): array
    {
        return [
            'permission_list' => ['sometimes', 'array'],
            'permission_list.*' => [
                'integer',
                Rule::exists(config('permission.table_names.permissions', 'permissions'), 'id')->where('guard_name', 'admin'),
            ],
        ];
    }
}
