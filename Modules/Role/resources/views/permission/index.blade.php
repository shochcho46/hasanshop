@extends('layouts.app')

@push('custome-css')

@endpush

@section('content')

<x-admin.page-header :title="__('role::roles.permissions')" :subtitle="__('role::roles.permissions_subtitle')" :breadcrumbs="[__('role::roles.users_permissions') => null, __('role::roles.permissions') => null]" />

    <div class="app-content">
        <div class="container">
            <div class="row">
                <div class="d-flex justify-content-between align-items-end mt-3 mb-3">


                    <form action="{{ url()->current() }}" method="GET" class="d-flex align-items-end gap-1">
                        {{-- @include('components.daterange') --}}
                        @include('components.search')
                    </form>

                    <a href="{{ route('admin.permissionCreate') }}" class="btn btn-outline-primary" title="{{ __('role::roles.add_permission') }}" aria-label="{{ __('role::roles.add_permission') }}">
                         <i class="mdi mdi-plus-circle mdi-12px"></i>
                    </a>
                </div>


                <div class="table-responsive">
                    <table class="table">
                        <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">{{ __('role::roles.name') }}</th>
                            <th scope="col" class="text-center">{{ __('role::roles.action') }}</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($datas as $index => $item)
                            <tr>
                                <th scope="row">{{ localized_number($datas->firstItem() + $index) }}</th>
                                @php($permLabel = __('role::permissions.labels.'.$item->name))
                                <td>{{ $item->name }}@if (is_string($permLabel) && $permLabel !== 'role::permissions.labels.'.$item->name) <span class="small text-body-secondary">· {{ $permLabel }}</span>@endif</td>

                                <td class="text-center">
                                    <a href="{{ route('admin.permissionEdit', $item->id) }}" class="btn btn-sm btn-outline-info" title="{{ __('role::roles.edit') }}" aria-label="{{ __('role::roles.edit') }}"> <i class="mdi mdi-pencil" aria-hidden="true"></i></a>

                                    <button type="button" class="btn btn-sm btn-outline-danger delete-btn" data-bs-toggle="modal" data-bs-target="#deleteModal" title="{{ __('role::roles.delete') }}" aria-label="{{ __('role::roles.delete') }}" data-url="{{ route('admin.permissionDestroy', $item->id) }}">
                                        <i class="mdi mdi-delete"></i>
                                    </button>


                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">{{ __('role::roles.empty') }}</td>
                            </tr>
                        @endforelse
                        @include('components.delete')
                        </tbody>
                    </table>

                    <div class="d-flex mt-3">
                        {{ $datas->links() }}
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection



@push('custome-js')

@endpush
