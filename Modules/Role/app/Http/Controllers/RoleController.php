<?php

namespace Modules\Role\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Role\Http\Requests\AssignPermissionsRequest;
use Modules\Role\Http\Requests\PermissionRequest;
use Modules\Role\Http\Requests\RoleRequest;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Roles & permissions for the admin guard. All routes require permission "roles.manage" (guard admin).
 */
class RoleController extends Controller
{
    private const GUARD = 'admin';

    public function roleIndex(Request $request)
    {
        $limit = min(max((int) ($request->limit ?? 20), 1), 100);
        $datas = Role::query()
            ->where('guard_name', self::GUARD)
            ->where('name', '!=', 'SuperAdmin')
            ->when($request->search, function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->search.'%');
            })
            ->orderBy('id', 'desc')
            ->paginate($limit);

        return view('role::role.index', compact('datas'));
    }

    public function roleCreate()
    {
        return view('role::role.create');
    }

    public function roleStore(RoleRequest $request)
    {
        Role::create(['name' => $request->validated('name'), 'guard_name' => self::GUARD]);

        return redirect()->route('admin.roleIndex')->with($this->toast(__('role::roles.flash.role_created')));
    }

    public function roleEdit(Role $role)
    {
        $this->ensureAdminGuard($role);
        $data = $role;

        return view('role::role.edit', compact('data'));
    }

    public function roleUpdate(RoleRequest $request, Role $role): RedirectResponse
    {
        $this->ensureAdminGuard($role);

        if ($role->name === 'SuperAdmin') {
            return redirect()->route('admin.roleIndex')->with($this->toast(__('role::roles.flash.super_rename'), 'error'));
        }

        $role->update(['name' => $request->validated('name')]);

        return redirect()->route('admin.roleIndex')->with($this->toast(__('role::roles.flash.role_updated')));
    }

    public function roleDestroy(Role $role)
    {
        $this->ensureAdminGuard($role);

        if ($role->name === 'SuperAdmin') {
            return redirect()->route('admin.roleIndex')->with($this->toast(__('role::roles.flash.super_delete'), 'error'));
        }

        $role->delete();

        return redirect()->route('admin.roleIndex')->with($this->toast(__('role::roles.flash.role_deleted')));
    }

    public function roleWithPermission(Role $role)
    {
        $this->ensureAdminGuard($role);
        $permissions = Permission::where('guard_name', self::GUARD)->orderBy('name')->get();
        $assignedPermissions = $role->permissions->pluck('id')->toArray();

        return view('role::role.assing', compact('role', 'permissions', 'assignedPermissions'));
    }

    public function roleWithPermissionStore(AssignPermissionsRequest $request, Role $role)
    {
        $this->ensureAdminGuard($role);

        $permissionNames = Permission::where('guard_name', self::GUARD)
            ->whereIn('id', $request->validated('permission_list', []))
            ->pluck('name');

        $role->syncPermissions($permissionNames);

        return redirect()->route('admin.roleIndex')->with($this->toast(__('role::roles.flash.permissions_assigned')));
    }

    public function permissionIndex(Request $request)
    {
        $limit = min(max((int) ($request->limit ?? 20), 1), 100);
        $datas = Permission::query()
            ->where('guard_name', self::GUARD)
            ->when($request->search, function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->search.'%');
            })
            ->orderBy('id', 'desc')
            ->paginate($limit);

        return view('role::permission.index', compact('datas'));
    }

    public function permissionCreate()
    {
        return view('role::permission.create');
    }

    public function permissionStore(PermissionRequest $request)
    {
        Permission::create(['name' => $request->validated('name'), 'guard_name' => self::GUARD]);

        return redirect()->route('admin.permissionIndex')->with($this->toast(__('role::roles.flash.permission_created')));
    }

    public function permissionEdit(Permission $permission)
    {
        $this->ensureAdminGuard($permission);
        $data = $permission;

        return view('role::permission.edit', compact('data'));
    }

    public function permissionUpdate(PermissionRequest $request, Permission $permission): RedirectResponse
    {
        $this->ensureAdminGuard($permission);
        $permission->update(['name' => $request->validated('name')]);

        return redirect()->route('admin.permissionIndex')->with($this->toast(__('role::roles.flash.permission_updated')));
    }

    public function permissionDestroy(Permission $permission)
    {
        $this->ensureAdminGuard($permission);
        $permission->delete();

        return redirect()->route('admin.permissionIndex')->with($this->toast(__('role::roles.flash.permission_deleted')));
    }

    private function ensureAdminGuard(Role|Permission $model): void
    {
        abort_unless($model->guard_name === self::GUARD, 404);
    }

    private function toast(string $message, string $type = 'success'): array
    {
        return ['message' => $message, 'alert-type' => $type];
    }
}
