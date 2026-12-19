@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.returns.title')" :subtitle="__('courier::accounts.returns.subtitle')"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.returns.title') => null]">
    <x-slot:actions>
        @can('courier.book')
            <a href="{{ route('admin.courier.returns.create', $query) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('courier::accounts.returns.create') }}</a>
        @endcan
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.returns.index'])
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                @include('courier::admin.partials.reply', ['reply' => $reply])
                @if ($reply?->ok)
                    @php
                        $ids = collect($reply->payload())->filter(fn ($row) => is_array($row) && is_scalar($row['id'] ?? null))->pluck('id');
                    @endphp
                    @if ($ids->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @foreach ($ids as $id)
                                <a href="{{ route('admin.courier.returns.show', ['id' => $id] + $query) }}" class="btn btn-sm btn-outline-secondary">{{ __('courier::accounts.returns.view') }} #{{ $id }}</a>
                            @endforeach
                        </div>
                    @endif
                @endif
                @include('courier::admin.partials.pager', ['route' => 'admin.courier.returns.index'])
            </div>
        </div>
    </div>
</div>
@endsection
