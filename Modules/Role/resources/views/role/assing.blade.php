@extends('layouts.app')

@push('custome-css')

@endpush

@section('content')

<x-admin.page-header :title="__('role::roles.role_permissions')" :subtitle="__('role::roles.role_permissions_subtitle', ['role' => $role->name])" :breadcrumbs="[__('role::roles.roles') => route('admin.roleIndex'), $role->name => null]" />

    <div class="app-content">
        <div class="container-fluid">
            <div class="row">

                <div class="card card-primary card-outline mb-4">
                    <div class="card-header">
                        <div class="card-title">{{ __('role::roles.assign_permissions') }}</div>
                    </div>
                    <form action="{{ route('admin.roleWithPermissionStore', $role->id) }}" method="post">
                        @csrf
                        @method('PUT')
                        <div class="card-body">
                            <label class="form-label">{{ __('role::roles.permissions_label') }}</label>
                            <div class="row">
                                @foreach($permissions as $index => $permission)
                                    <div class="col-md-2 col-6">
                                        <div class="form-check m-2">
                                            <input type="checkbox" class="form-check-input" name="permission_list[]" value="{{ $permission->id }}"
                                                id="perm_{{ $permission->id }}"
                                                {{ in_array($permission->id, $assignedPermissions) ? 'checked' : '' }}>
                                            @php($permLabel = __('role::permissions.labels.'.$permission->name))
                                            <label class="form-check-label" for="perm_{{ $permission->id }}">
                                                @if (is_string($permLabel) && $permLabel !== 'role::permissions.labels.'.$permission->name)
                                                    {{ $permLabel }} <small class="d-block text-body-secondary"><code>{{ $permission->name }}</code></small>
                                                @else
                                                    {{ $permission->name }}
                                                @endif
                                            </label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">{{ __('role::roles.update_role') }}</button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>
@endsection



@push('custome-js')

@endpush
