@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.police.title')" :subtitle="__('courier::accounts.police.subtitle', ['name' => $account->driverLabel()])"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.police.title') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.police-stations'])
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <div class="mb-3" style="max-width:360px">
                    <label class="form-label small" for="area-search">{{ __('courier::accounts.police.search') }}</label>
                    <input type="search" id="area-search" class="form-control form-control-sm" placeholder="{{ __('courier::accounts.police.search_placeholder') }}" data-area-search>
                </div>
                <div data-area-results>
                    @include('courier::admin.partials.reply', ['reply' => $reply])
                </div>
            </div>
        </div>
    </div>
</div>
@push('custome-js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var input = document.querySelector('[data-area-search]');
            var rows = document.querySelectorAll('[data-area-results] tbody tr');
            if (!input) { return; }
            input.addEventListener('input', function () {
                var q = input.value.trim().toLowerCase();
                rows.forEach(function (row) { row.hidden = q !== '' && row.textContent.toLowerCase().indexOf(q) === -1; });
            });
        });
    </script>
@endpush
@endsection
