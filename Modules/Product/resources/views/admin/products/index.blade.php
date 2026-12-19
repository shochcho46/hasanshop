@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('product::admin.products')" :subtitle="$selectedCategory ? __('product::admin.in_category', ['category' => $selectedCategory->tr('name')]) : __('product::admin.subtitle')" :breadcrumbs="[__('product::admin.products') => null]">
    <x-slot:actions>
        @can('products.create')
            <a href="{{ route('admin.products.create', array_filter(['category' => $filters['category'] ?? null])) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('product::admin.new_product') }}</a>
        @endcan
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <x-admin.filter-bar :action="route('admin.products.index')" :reset-url="route('admin.products.index')">
                    <div class="col-md-3">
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
                    <div class="col-md-2">
                        <label class="form-label small" for="status">{{ __('product::admin.status') }}</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">{{ __('product::admin.all') }}</option>
                            @foreach (__('product::admin.status_options') as $v => $l)
                                <option value="{{ $v }}" @selected(($filters['status'] ?? '') === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if ($inventoryEnabled)
                        <div class="col-md-2">
                            <label class="form-label small" for="stock">{{ __('product::admin.stock') }}</label>
                            <select id="stock" name="stock" class="form-select">
                                <option value="">{{ __('product::admin.any') }}</option>
                                @foreach (__('product::admin.stock_options') as $v => $l)
                                    <option value="{{ $v }}" @selected(($filters['stock'] ?? '') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </x-admin.filter-bar>

                @if ($products->isEmpty())
                    <x-admin.empty-state :title="__('product::admin.empty_title')" :message="__('product::admin.empty_message')">
                        @can('products.create')
                            <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm">{{ __('product::admin.new_product') }}</a>
                        @endcan
                    </x-admin.empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:56px"></th>
                                    <th>{{ __('product::admin.col_product') }}</th>
                                    <th>{{ __('product::admin.col_category') }}</th>
                                    <th>{{ __('product::admin.col_price') }}</th>
                                    <th>{{ __('product::admin.col_stock') }}</th>
                                    <th>{{ __('product::admin.col_active') }}</th>
                                    <th class="text-end">{{ __('product::admin.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($products as $product)
                                    @php($availability = $product->availability())
                                    <tr>
                                        <td><img src="{{ $product->imageUrl('thumb') }}" alt="" width="44" height="44" class="rounded-2" style="object-fit:cover" loading="lazy"></td>
                                        <td>
                                            <div class="fw-medium">{{ $product->tr('name') }}</div>
                                            <div class="small text-body-secondary">
                                                @if ($product->sku) {{ __('product::admin.sku', ['sku' => $product->sku]) }} @endif
                                                @if ($product->is_featured) <x-admin.status-badge status="featured" /> @endif
                                            </div>
                                        </td>
                                        <td class="small">{{ $product->category?->tr('name') ?? '—' }}</td>
                                        <td class="text-nowrap">
                                            <x-admin.money :amount="$product->selling_price" class="fw-semibold" />
                                            @if ($product->has_discount)
                                                <x-admin.money :amount="$product->regular_price" strike />
                                                <span class="badge text-bg-danger">{{ __('product::admin.discount_off', ['percent' => localized_number($product->discount_percentage)]) }}</span>
                                            @endif
                                        </td>
                                        <td class="text-nowrap">
                                            <x-admin.status-badge :status="$availability" />
                                            @if ($availability !== \Modules\Product\Enums\StockAvailability::Unlimited)
                                                <span class="small text-body-secondary">{{ localized_number($product->stock_quantity) }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @can('products.edit')
                                                <form method="post" action="{{ route('admin.products.toggle', [$product, 'active']) }}">
                                                    @csrf @method('patch')
                                                    <div class="form-check form-switch m-0">
                                                        <input class="form-check-input" type="checkbox" role="switch" @checked($product->is_active)
                                                               onchange="this.form.submit()" aria-label="{{ __('product::admin.active') }}">
                                                    </div>
                                                </form>
                                            @else
                                                <x-admin.status-badge :status="$product->is_active" />
                                            @endcan
                                        </td>
                                        <td class="text-end">
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">{{ __('product::admin.actions') }}</button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @can('products.edit')
                                                        <li><a class="dropdown-item" href="{{ route('admin.products.edit', $product) }}"><i class="bi bi-pencil me-1"></i> {{ __('product::admin.edit') }}</a></li>
                                                        <li>
                                                            <form method="post" action="{{ route('admin.products.toggle', [$product, 'featured']) }}">
                                                                @csrf @method('patch')
                                                                <button class="dropdown-item"><i class="bi bi-star me-1"></i> {{ $product->is_featured ? __('product::admin.remove_featured') : __('product::admin.mark_featured') }}</button>
                                                            </form>
                                                        </li>
                                                    @endcan
                                                    @can('products.create')
                                                        <li>
                                                            <form method="post" action="{{ route('admin.products.duplicate', $product) }}">
                                                                @csrf
                                                                <button class="dropdown-item"><i class="bi bi-copy me-1"></i> {{ __('product::admin.duplicate') }}</button>
                                                            </form>
                                                        </li>
                                                    @endcan
                                                    @can('inventory.view')
                                                        <li><a class="dropdown-item" href="{{ route('admin.inventory.movements', $product) }}"><i class="bi bi-clock-history me-1"></i> {{ __('product::admin.stock_history') }}</a></li>
                                                    @endcan
                                                    @can('products.delete')
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <button type="button" class="dropdown-item text-danger delete-btn" data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                                    data-url="{{ route('admin.products.destroy', $product) }}">
                                                                <i class="bi bi-trash me-1"></i> {{ __('product::admin.delete') }}
                                                            </button>
                                                        </li>
                                                    @endcan
                                                </ul>
                                            </div>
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

@can('products.delete')
    @include('components.delete')
@endcan
@endsection
