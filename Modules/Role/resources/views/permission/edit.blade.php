@extends('layouts.app')

@push('custome-css')

@endpush

@section('content')

<x-admin.page-header :title="__('role::roles.edit_permission')" :breadcrumbs="[__('role::roles.permissions') => route('admin.permissionIndex'), __('role::roles.edit_permission') => null]" />

    <div class="app-content">
        <div class="container">
            <div class="row">
                <div class="text-end m-3">
                    <a href="{{ route('admin.permissionIndex') }}" class="btn btn-outline-primary" title="{{ __('role::roles.back_to_list') }}" aria-label="{{ __('role::roles.back_to_list') }}"><span class="mdi mdi-format-list-text" aria-hidden="true"></span></a>
                </div>

                <div class="card card-primary card-outline mb-4"> <!--begin::Header-->
                    <div class="card-header">
                        <div class="card-title">{{ __('role::roles.edit_permission_card') }}</div>
                    </div> <!--end::Header--> <!--begin::Form-->
                    <form action="{{route('admin.permissionUpdate',$data->id)}}" method="post" enctype="multipart/form-data">
                        @csrf
                        @method('put')
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="name" class="form-label">{{ __('role::roles.permission_name') }}</label>
                                <input type="text" class="form-control text-lowercase" id="name" name="name" placeholder="{{ __('role::roles.permission_name_placeholder') }}" value="{{ $data->name }}" required>
                                @error('name')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                        </div> <!--end::Body--> <!--begin::Footer-->
                        <div class="card-footer"> <button type="submit" class="btn btn-primary">{{ __('role::roles.update') }}</button> </div> <!--end::Footer-->
                    </form> <!--end::Form-->
                </div>

            </div>
        </div>
    </div>
@endsection



@push('custome-js')

@endpush
