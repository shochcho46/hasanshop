<?php

namespace Modules\Role\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Role\Http\Requests\AdminUserRequest;
use Spatie\Permission\Models\Role;

/**
 * Back-office accounts: list, create, edit (incl. role) and activate/deactivate.
 * Every route requires roles.manage (guard admin). Safety rules:
 *  - an admin cannot change their own role or deactivate themselves (no self lock-out);
 *  - only a SuperAdmin can grant the SuperAdmin role or edit / deactivate a SuperAdmin account.
 */
class AdminUserController extends Controller
{
    private const GUARD = 'admin';

    private const SUPER = 'SuperAdmin';

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'role' => ['nullable', 'string', Rule::exists(config('permission.table_names.roles', 'roles'), 'name')->where('guard_name', self::GUARD)],
        ]);

        $admins = Admin::query()
            ->with('roles:id,name')
            ->when($filters['search'] ?? null, function ($query, string $search) {
                $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', '%'.preg_replace('/\D+/', '', $search).'%'));
            })
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->where('status', 1))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->where('status', 0))
            ->when($filters['role'] ?? null, fn ($q, string $role) => $q->role($role, self::GUARD))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('role::admins.index', [
            'admins' => $admins,
            'roles' => $this->roleOptions($request->user('admin')),
            'allRoles' => Role::query()->where('guard_name', self::GUARD)->orderBy('name')->pluck('name'),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        return view('role::admins.form', [
            'admin' => new Admin(['status' => 1]),
            'roles' => $this->roleOptions($request->user('admin')),
            'currentRole' => null,
        ]);
    }

    public function store(AdminUserRequest $request): RedirectResponse
    {
        $actor = $request->user('admin');
        $data = $request->validated();
        $this->guardRoleGrant($actor, $data['role'] ?? null);

        $admin = DB::transaction(function () use ($data) {
            $admin = Admin::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'status' => (int) ($data['status'] ?? true),
            ]);
            $admin->syncRoles(array_filter([$data['role'] ?? null]));

            return $admin;
        });

        return redirect()->route('admin.admins.index')->with($this->toast(__('role::admins.flash.created', ['name' => $admin->name])));
    }

    public function edit(Request $request, Admin $admin): View
    {
        $this->guardSuperTarget($request->user('admin'), $admin);

        return view('role::admins.form', [
            'admin' => $admin,
            'roles' => $this->roleOptions($request->user('admin')),
            'currentRole' => $admin->getRoleNames()->first(),
        ]);
    }

    public function update(AdminUserRequest $request, Admin $admin): RedirectResponse
    {
        $actor = $request->user('admin');
        $this->guardSuperTarget($actor, $admin);
        $data = $request->validated();
        $isSelf = $actor->is($admin);

        if (! $isSelf) {
            $this->guardRoleGrant($actor, $data['role'] ?? null);
        }

        DB::transaction(function () use ($admin, $data, $isSelf) {
            $admin->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);
            if (! empty($data['password'])) {
                $admin->password = $data['password'];
            }
            if (! $isSelf && array_key_exists('status', $data)) {
                $admin->status = (int) $data['status'];
            }
            $admin->save();

            if (! $isSelf) {
                $admin->syncRoles(array_filter([$data['role'] ?? null]));
            }
        });

        $message = $isSelf ? __('role::admins.flash.self_updated') : __('role::admins.flash.updated', ['name' => $admin->name]);

        return redirect()->route('admin.admins.index')->with($this->toast($message));
    }

    public function toggle(Request $request, Admin $admin): RedirectResponse
    {
        $actor = $request->user('admin');

        if ($actor->is($admin)) {
            return back()->with($this->toast(__('role::admins.flash.cannot_deactivate_self'), 'error'));
        }

        $this->guardSuperTarget($actor, $admin);

        $admin->status = $admin->isActive() ? 0 : 1;
        $admin->save();

        return back()->with($this->toast($admin->isActive() ? __('role::admins.flash.reactivated', ['name' => $admin->name]) : __('role::admins.flash.deactivated', ['name' => $admin->name])));
    }

    /** @return list<string> roles the acting admin may assign */
    private function roleOptions(?Admin $actor): array
    {
        return Role::query()
            ->where('guard_name', self::GUARD)
            ->when(! $actor?->hasRole(self::SUPER), fn ($q) => $q->where('name', '!=', self::SUPER))
            ->orderBy('name')
            ->pluck('name')
            ->all();
    }

    private function guardRoleGrant(Admin $actor, ?string $role): void
    {
        abort_if($role === self::SUPER && ! $actor->hasRole(self::SUPER), 403, __('role::admins.flash.super_grant'));
    }

    private function guardSuperTarget(Admin $actor, Admin $target): void
    {
        abort_if($target->hasRole(self::SUPER) && ! $actor->hasRole(self::SUPER), 403, __('role::admins.flash.super_target'));
    }

    private function toast(string $message, string $type = 'success'): array
    {
        return ['message' => $message, 'alert-type' => $type];
    }
}
