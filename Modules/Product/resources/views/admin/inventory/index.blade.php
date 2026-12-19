@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('product::inventory.inventory')" :subtitle="__('product::inventory.subtitle')" :breadcrumbs="[__('product::inventory.inventory') => null]" />

<div class="app-content">
    <div class="container-fluid">
        @unless ($inventoryEnabled)
            <div class="alert alert-info">
                {{ __('product::inventory.disabled_notice') }}
                @can('settings.view')
                    <a href="{{ route('admin.settings.edit', 'inventory') }}">{{ __('product::inventory.change_in_settings') }}</a>.
                @endcan
            </div>
        @endunless

        <div class="row g-3 mb-3">
            <div class="col-sm-4">
                <x-admin.stat-card :title="__('product::inventory.low_stock')" :value="localized_number($counts['low_stock'])" icon="bi bi-exclamation-triangle" variant="warning"
                                   :href="route('admin.inventory.index', ['stock' => 'low_stock'])" />
            </div>
            <div class="col-sm-4">
                <x-admin.stat-card :title="__('product::inventory.out_of_stock')" :value="localized_number($counts['out_of_stock'])" icon="bi bi-x-octagon" variant="danger"
                                   :href="route('admin.inventory.index', ['stock' => 'out_of_stock'])" />
            </div>
            <div class="col-sm-4">
                <x-admin.stat-card :title="__('product::inventory.not_tracked')" :value="localized_number($counts['untracked'])" icon="bi bi-infinity" variant="info"
                                   :href="route('admin.inventory.index', ['stock' => 'untracked'])" />
            </div>
        </div>

        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <x-admin.filter-bar :action="route('admin.inventory.index')" :reset-url="route('admin.inventory.index')">
                    <div class="col-md-4">
                        <label class="form-label small" for="q">{{ __('product::admin.search') }}</label>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('product::admin.search_placeholder') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small" for="category">{{ __('product::admin.category') }}</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">{{ __('product::admin.all_categories') }}</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected((string) ($filters['category'] ?? '') === (string) $c->id)>{{ $c->tr('name') }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small" for="stock">{{ __('product::admin.stock') }}</label>
                        <select id="stock" name="stock" class="form-select">
                            <option value="">{{ __('product::admin.any') }}</option>
                            @foreach (['low_stock', 'out_of_stock', 'in_stock', 'untracked'] as $v)
                                @php($l = __('product::admin.stock_options.'.$v))
                                <option value="{{ $v }}" @selected(($filters['stock'] ?? '') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </x-admin.filter-bar>

                @if ($errors->has('quantity'))
                    <div class="alert alert-danger">{{ $errors->first('quantity') }}</div>
                @endif

                @if ($products->isEmpty())
                    <x-admin.empty-state :title="__('product::inventory.empty_title')" icon="bi bi-boxes" />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:56px"></th>
                                    <th>{{ __('product::inventory.col_product') }}</th>
                                    <th>{{ __('product::inventory.col_category') }}</th>
                                    <th class="text-end">{{ __('product::inventory.col_in_stock') }}</th>
                                    <th>{{ __('product::inventory.col_state') }}</th>
                                    <th class="text-end">{{ __('product::inventory.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    <tr>
                                        <td><img src="{{ $product->imageUrl('thumb') }}" alt="" width="40" height="40" class="rounded-2" style="object-fit:cover" loading="lazy"></td>
                                        <td>
                                            <div class="fw-medium">{{ $product->tr('name') }}</div>
                                            @if ($product->sku)<div class="small text-body-secondary">{{ __('product::admin.sku', ['sku' => $product->sku]) }}</div>@endif
                                        </td>
                                        <td class="small">{{ $product->category?->tr('name') ?? '—' }}</td>
                                        <td class="text-end fw-semibold">{{ localized_number($product->stock_quantity) }}</td>
                                        <td><x-admin.status-badge :status="$product->availability()" /></td>
                                        <td class="text-end text-nowrap">
                                            @can('inventory.adjust')
                                                <button type="button" class="btn btn-sm btn-outline-primary js-adjust" data-bs-toggle="modal" data-bs-target="#adjustModal"
                                                        data-url="{{ route('admin.inventory.adjust', $product) }}" data-name="{{ $product->tr('name') }}"
                                                        data-stock="{{ $product->stock_quantity }}">
                                                    <i class="bi bi-plus-slash-minus"></i> {{ __('product::inventory.adjust') }}
                                                </button>
                                            @endcan
                                            <a href="{{ route('admin.inventory.movements', $product) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-clock-history"></i> {{ __('product::inventory.history') }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $products->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@can('inventory.adjust')
    @include('product::admin.inventory.partials.adjust-modal')
@endcan
@endsection
