@extends('layouts.app')

@push('custome-css')

@endpush

@section('content')

<x-admin.page-header :title="__('role::roles.new_role')" :breadcrumbs="[__('role::roles.roles') => route('admin.roleIndex'), __('role::roles.new_role') => null]" />

    <div class="app-content">
        <div class="container">
            <div class="row">
                <div class="text-end m-3">

                    <a href="{{ route('admin.roleIndex') }}" class="btn btn-primary">{{ __('role::roles.list') }}</a>
                </div>

                <div class="card card-primary card-outline mb-4"> <!--begin::Header-->
                    <div class="card-header">
                        <div class="card-title">{{ __('role::roles.role_list') }}</div>
                    </div> <!--end::Header--> <!--begin::Form-->
                    <form action="{{route('admin.roleStore')}}" method="post" enctype="multipart/form-data">
                        @csrf
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="name" class="form-label">{{ __('role::roles.role_name') }}</label>
                                <input type="text" class="form-control text-lowercase" id="name" name="name" placeholder="{{ __('role::roles.role_name_placeholder') }}" required>
                                @error('name')
                                    <span class="text-danger">{{ $message }}</span>
                                @enderror
                            </div>

                        </div> <!--end::Body--> <!--begin::Footer-->
                        <div class="card-footer"> <button type="submit" class="btn btn-primary">{{ __('role::roles.submit') }}</button> </div> <!--end::Footer-->
                    </form> <!--end::Form-->
                </div>

            </div>
        </div>
    </div>
@endsection



@push('custome-js')

@endpush
