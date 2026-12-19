@extends('layouts.app')

@section('content')
@php($stateLabel = \Illuminate\Support\Str::headline($state))
<x-admin.page-header :title="__('courier::accounts.parcels.title', ['state' => $stateLabel])"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.dashboard.title') => route('admin.courier.dashboard', $query), $stateLabel => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.parcels', 'routeParams' => ['state' => $state]])
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                @include('courier::admin.partials.reply', ['reply' => $reply])
                @include('courier::admin.partials.pager', ['route' => 'admin.courier.parcels', 'routeParams' => ['state' => $state]])
            </div>
        </div>
    </div>
</div>
@endsection
