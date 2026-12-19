@extends('layouts.app')

@section('title', __('role::admins.admins'))

@section('content')
    <x-admin.page-header :title="__('role::admins.admins')" :subtitle="__('role::admins.subtitle')"
        :breadcrumbs="[__('role::admins.users_permissions') => route('admin.roleIndex'), __('role::admins.admins') => null]">
        <x-slot:actions>
            <a href="{{ route('admin.admins.create') }}" class="btn btn-primary"><i class="bi bi-person-plus"></i> {{ __('role::admins.new_admin') }}</a>
        </x-slot:actions>
    </x-admin.page-header>

    <div class="app-content">
        <div class="container-fluid">
            <x-admin.filter-bar :action="route('admin.admins.index')" :reset-url="route('admin.admins.index')">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label">{{ __('role::admins.search') }}</label>
                    <input type="search" id="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="{{ __('role::admins.search_placeholder') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label for="status" class="form-label">{{ __('role::admins.status') }}</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">{{ __('role::admins.all') }}</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('role::admins.active') }}</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('role::admins.inactive') }}</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="role" class="form-label">{{ __('role::admins.role') }}</label>
                    <select id="role" name="role" class="form-select">
                        <option value="">{{ __('role::admins.all_roles') }}</option>
                        @foreach ($allRoles as $role)
                            <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ $role }}</option>
                        @endforeach
                    </select>
                </div>
            </x-admin.filter-bar>

            <div class="card">
                <div class="card-body p-0">
                    @if ($admins->isEmpty())
                        <x-admin.empty-state icon="bi bi-people" :title="__('role::admins.empty_title')" :message="__('role::admins.empty_message')" />
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th scope="col">{{ __('role::admins.name') }}</th>
                                        <th scope="col">{{ __('role::admins.contact') }}</th>
                                        <th scope="col">{{ __('role::admins.role') }}</th>
                                        <th scope="col">{{ __('role::admins.status') }}</th>
                                        <th scope="col" class="text-end">{{ __('role::admins.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($admins as $item)
                                        @php($isSelf = auth('admin')->id() === $item->id)
                                        <tr>
                                            <td class="fw-semibold">{{ $item->name }} @if ($isSelf)<span class="status-badge status-primary no-dot ms-1">{{ __('role::admins.you') }}</span>@endif</td>
                                            <td><div>{{ $item->email }}</div><div class="small text-body-secondary">{{ $item->phone }}</div></td>
                                            <td>
                                                @forelse ($item->roles as $role)
                                                    <span class="status-badge status-accent no-dot">{{ $role->name }}</span>
                                                @empty
                                                    <span class="text-body-secondary small">{{ __('role::admins.no_role') }}</span>
                                                @endforelse
                                            </td>
                                            <td><x-admin.status-badge :status="$item->isActive() ? 'active' : 'inactive'" /></td>
                                            <td class="text-end text-nowrap">
                                                <a href="{{ route('admin.admins.edit', $item) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> {{ __('role::admins.edit') }}</a>
                                                @unless ($isSelf)
                                                    <form method="POST" action="{{ route('admin.admins.toggle', $item) }}" class="d-inline">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn btn-sm {{ $item->isActive() ? 'btn-outline-danger' : 'btn-outline-secondary' }}">
                                                            {{ $item->isActive() ? __('role::admins.deactivate') : __('role::admins.activate') }}
                                                        </button>
                                                    </form>
                                                @endunless
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            <div class="mt-3">{{ $admins->links() }}</div>
        </div>
    </div>
@endsection
