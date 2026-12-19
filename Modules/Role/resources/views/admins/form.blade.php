@extends('layouts.app')

@section('title', $admin->exists ? __('role::admins.edit_admin') : __('role::admins.new_admin'))

@php($isSelf = $admin->exists && auth('admin')->id() === $admin->id)

@section('content')
    <x-admin.page-header :title="$admin->exists ? __('role::admins.edit_named', ['name' => $admin->name]) : __('role::admins.new_admin')"
        :breadcrumbs="[__('role::admins.admins') => route('admin.admins.index'), ($admin->exists ? __('role::admins.edit') : __('role::admins.new')) => null]" />

    <div class="app-content">
        <div class="container-fluid">
            <form method="POST" action="{{ $admin->exists ? route('admin.admins.update', $admin) : route('admin.admins.store') }}" novalidate>
                @csrf
                @if ($admin->exists) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-lg-8">
                        <div class="card">
                            <div class="card-header"><h2 class="card-title">{{ __('role::admins.account') }}</h2></div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6"><x-admin.form-field name="name" :label="__('role::admins.full_name')" :value="$admin->name" required autocomplete="name" /></div>
                                    <div class="col-md-6"><x-admin.form-field name="email" type="email" :label="__('role::admins.email')" :value="$admin->email" required autocomplete="email" /></div>
                                    <div class="col-md-6"><x-admin.form-field name="phone" type="tel" :label="__('role::admins.mobile')" :value="$admin->phone" required placeholder="01XXXXXXXXX" inputmode="numeric" /></div>
                                </div>
                                <hr class="my-2">
                                <div class="row">
                                    <div class="col-md-6"><x-admin.form-field name="password" type="password" :label="$admin->exists ? __('role::admins.new_password') : __('role::admins.password')" :required="! $admin->exists" autocomplete="new-password"
                                        :help="$admin->exists ? __('role::admins.keep_password') : __('role::admins.password_hint')" /></div>
                                    <div class="col-md-6"><x-admin.form-field name="password_confirmation" type="password" :label="__('role::admins.confirm_password')" autocomplete="new-password" /></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header"><h2 class="card-title">{{ __('role::admins.access') }}</h2></div>
                            <div class="card-body">
                                @if ($isSelf)
                                    <p class="small text-body-secondary mb-0">{{ __('role::admins.self_note') }}</p>
                                    <p class="mt-2 mb-0">{{ __('role::admins.role_label') }} <strong>{{ $currentRole ?? __('role::admins.no_role') }}</strong></p>
                                @else
                                    <x-admin.form-field name="role" type="select" :label="__('role::admins.role')" :value="$currentRole" :placeholder="__('role::admins.no_role_access')"
                                        :options="array_combine($roles, $roles)" :help="__('role::admins.role_help')" />
                                    <input type="hidden" name="status" value="0">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" role="switch" id="status" name="status" value="1" @checked(old('status', $admin->isActive()))>
                                        <label class="form-check-label" for="status">{{ __('role::admins.active_switch') }}</label>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" class="btn btn-primary flex-fill">{{ $admin->exists ? __('role::admins.save_changes') : __('role::admins.create') }}</button>
                            <a href="{{ route('admin.admins.index') }}" class="btn btn-outline-secondary">{{ __('role::admins.cancel') }}</a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
