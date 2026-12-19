@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.payouts.title')" :subtitle="__('courier::accounts.payouts.subtitle', ['name' => $account->name])"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.payouts.title') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.payouts.index'])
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
                                <a href="{{ route('admin.courier.payouts.show', ['id' => $id] + $query) }}" class="btn btn-sm btn-outline-secondary">{{ __('courier::accounts.payouts.view') }} #{{ $id }}</a>
                            @endforeach
                        </div>
                    @endif
                @endif
                @include('courier::admin.partials.pager', ['route' => 'admin.courier.payouts.index'])
            </div>
        </div>
    </div>
</div>
@endsection
