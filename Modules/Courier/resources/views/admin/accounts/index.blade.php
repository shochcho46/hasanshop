@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('courier::accounts.accounts.title')" :subtitle="__('courier::accounts.accounts.subtitle')"
    :breadcrumbs="[__('courier::courier.courier') => route('admin.courier.index'), __('courier::accounts.accounts.title') => null]">
    <x-slot:actions>
        @can('settings.edit')
            <a href="{{ route('admin.courier.accounts.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('courier::accounts.accounts.add') }}</a>
        @endcan
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        @if ($newToken = session('courier_new_token'))
            <div class="alert alert-success" role="alert">
                <p class="mb-2"><i class="bi bi-key"></i> {{ __('courier::accounts.accounts.token_new', ['name' => $newToken['name']]) }}</p>
                <input type="text" class="form-control font-monospace" value="{{ $newToken['token'] }}" readonly onclick="this.select()" aria-label="{{ __('courier::accounts.accounts.webhook_token') }}">
            </div>
        @endif

        @if ($accounts->isEmpty() && $legacyConfigured)
            <div class="alert alert-info d-flex flex-wrap align-items-center gap-2">
                <div class="flex-grow-1">
                    <strong>{{ __('courier::accounts.accounts.legacy_title') }}</strong><br>
                    <span class="small">{{ __('courier::accounts.accounts.legacy_body') }}</span>
                </div>
                @can('settings.edit')
                    <form action="{{ route('admin.courier.accounts.import') }}" method="post">
                        @csrf
                        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-box-arrow-in-down"></i> {{ __('courier::accounts.accounts.import') }}</button>
                    </form>
                @endcan
            </div>
        @endif

        <div class="card shadow-sm mb-4" style="border-radius:14px">
            <div class="card-body p-0">
                @if ($accounts->isEmpty())
                    <x-admin.empty-state :title="__('courier::accounts.accounts.empty')" icon="bi bi-truck">
                        @can('settings.edit')
                            <a href="{{ route('admin.courier.accounts.create') }}" class="btn btn-primary btn-sm">{{ __('courier::accounts.accounts.add') }}</a>
                        @endcan
                    </x-admin.empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('courier::accounts.accounts.name') }}</th>
                                    <th>{{ __('courier::accounts.accounts.driver') }}</th>
                                    <th>{{ __('courier::accounts.accounts.status') }}</th>
                                    <th>{{ __('courier::accounts.accounts.keys') }}</th>
                                    <th>{{ __('courier::accounts.accounts.webhook_token') }}</th>
                                    <th class="text-end">{{ __('courier::accounts.accounts.shipments') }}</th>
                                    <th class="text-end"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($accounts as $account)
                                    <tr>
                                        <td class="fw-semibold">
                                            {{ $account->name }}
                                            @if ($account->is_default)
                                                <span class="badge text-bg-primary ms-1">{{ __('courier::accounts.accounts.default') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $drivers[$account->driver] ?? $account->driverLabel() }}</td>
                                        <td>
                                            <span class="badge rounded-pill text-bg-{{ $account->is_active ? 'success' : 'secondary' }}">{{ $account->is_active ? __('courier::accounts.accounts.active') : __('courier::accounts.accounts.inactive') }}</span>
                                        </td>
                                        <td class="small">
                                            @if ($account->hasCredential('api_key') && $account->hasCredential('secret_key'))
                                                <i class="bi bi-check-circle text-success"></i> {{ __('courier::accounts.accounts.keys_saved') }}
                                            @else
                                                <i class="bi bi-exclamation-circle text-warning"></i> {{ __('courier::accounts.accounts.keys_missing') }}
                                            @endif
                                        </td>
                                        <td class="small text-body-secondary">{{ filled($account->webhook_token) ? __('courier::accounts.accounts.token_saved') : '—' }}</td>
                                        <td class="text-end">{{ localized_number($account->shipments_count) }}</td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('admin.courier.dashboard', ['account' => $account->id]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('courier::accounts.accounts.tools') }}"><i class="bi bi-speedometer2"></i> {{ __('courier::accounts.accounts.tools') }}</a>
                                            <form action="{{ route('admin.courier.accounts.test', $account) }}" method="post" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-plug"></i> {{ __('courier::accounts.accounts.test') }}</button>
                                            </form>
                                            @can('settings.edit')
                                                @unless ($account->is_default)
                                                    <form action="{{ route('admin.courier.accounts.default', $account) }}" method="post" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('courier::accounts.accounts.make_default') }}</button>
                                                    </form>
                                                @endunless
                                                <a href="{{ route('admin.courier.accounts.edit', $account) }}" class="btn btn-sm btn-outline-secondary" aria-label="{{ __('courier::accounts.accounts.edit') }}"><i class="bi bi-pencil"></i></a>
                                                <button type="button" class="btn btn-sm btn-outline-danger" aria-label="{{ __('courier::accounts.accounts.delete') }}"
                                                        data-bs-toggle="modal" data-bs-target="#confirmModal"
                                                        data-confirm-url="{{ route('admin.courier.accounts.destroy', $account) }}" data-confirm-method="DELETE"
                                                        data-confirm-title="{{ __('courier::accounts.accounts.delete') }}"
                                                        data-confirm-message="{{ __('courier::accounts.accounts.delete_confirm', ['name' => $account->name]) }}"
                                                        data-confirm-button="{{ __('courier::accounts.accounts.delete') }}"><i class="bi bi-trash"></i></button>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-header"><div class="card-title"><i class="bi bi-broadcast"></i> {{ __('courier::accounts.accounts.webhook_title') }}</div></div>
            <div class="card-body">
                <p class="small">{{ __('courier::accounts.accounts.webhook_help') }}</p>
                <label class="form-label small" for="courier-webhook-url">{{ __('courier::accounts.accounts.webhook_url') }}</label>
                <input type="text" id="courier-webhook-url" class="form-control font-monospace mb-3" value="{{ $webhookUrl }}" readonly onclick="this.select()">
                @can('settings.edit')
                    @if ($accounts->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($accounts as $account)
                                <button type="button" class="btn btn-sm btn-outline-warning"
                                        data-bs-toggle="modal" data-bs-target="#confirmModal"
                                        data-confirm-url="{{ route('admin.courier.accounts.token', $account) }}" data-confirm-method="POST"
                                        data-confirm-title="{{ __('courier::accounts.accounts.regenerate') }}"
                                        data-confirm-message="{{ __('courier::accounts.accounts.regenerate_confirm') }}"
                                        data-confirm-button="{{ __('courier::accounts.accounts.regenerate') }}">
                                    <i class="bi bi-arrow-repeat"></i> {{ __('courier::accounts.accounts.regenerate') }}: {{ $account->name }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endcan
            </div>
        </div>
    </div>
</div>

<x-admin.confirm-modal />
@endsection
