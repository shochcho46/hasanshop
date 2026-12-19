@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('category::admin.categories')" :subtitle="__('category::admin.subtitle')" :breadcrumbs="[__('category::admin.categories') => null]">
    <x-slot:actions>
        @can('categories.create')
            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('category::admin.new_category') }}</a>
        @endcan
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <x-admin.filter-bar :action="route('admin.categories.index')" :reset-url="route('admin.categories.index')">
                    <div class="col-md-4">
                        <label class="form-label small" for="q">{{ __('category::admin.search') }}</label>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('category::admin.search_placeholder') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small" for="status">{{ __('category::admin.status') }}</label>
                        <select id="status" name="status" class="form-select">
                            <option value="">{{ __('category::admin.all') }}</option>
                            <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('category::admin.active') }}</option>
                            <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('category::admin.inactive') }}</option>
                        </select>
                    </div>
                </x-admin.filter-bar>

                @if ($errors->has('reassign_to'))
                    <div class="alert alert-danger">{{ $errors->first('reassign_to') }}</div>
                @endif

                @if ($categories->isEmpty())
                    <x-admin.empty-state :title="__('category::admin.empty_title')" :message="__('category::admin.empty_message')">
                        @can('categories.create')
                            <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm">{{ __('category::admin.new_category') }}</a>
                        @endcan
                    </x-admin.empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:56px"></th>
                                    <th>{{ __('category::admin.col_name') }}</th>
                                    <th class="text-center">{{ __('category::admin.col_products') }}</th>
                                    <th style="width:150px">{{ __('category::admin.col_display_order') }}</th>
                                    <th>{{ __('category::admin.col_status') }}</th>
                                    <th class="text-end">{{ __('category::admin.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($categories as $category)
                                    <tr>
                                        <td>
                                            @if ($url = $category->imageUrl())
                                                <img src="{{ $url }}" alt="" width="40" height="40" class="rounded-2" style="object-fit:cover" loading="lazy">
                                            @else
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-2 bg-body-tertiary text-body-secondary" style="width:40px;height:40px"><i class="bi bi-tag"></i></span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="fw-medium">{{ $category->tr('name') }}</div>
                                            <div class="small text-body-secondary">/{{ $category->slug }}</div>
                                        </td>
                                        <td class="text-center">
                                            @can('products.view')
                                                <a href="{{ route('admin.products.index', ['category' => $category->id]) }}" class="badge text-bg-light text-decoration-none">{{ localized_number($category->products_count) }}</a>
                                            @else
                                                <span class="badge text-bg-light">{{ localized_number($category->products_count) }}</span>
                                            @endcan
                                        </td>
                                        <td>
                                            @can('categories.edit')
                                                <form method="post" action="{{ route('admin.categories.sort', $category) }}" class="d-flex gap-1">
                                                    @csrf @method('patch')
                                                    <input type="number" name="sort_order" value="{{ $category->sort_order }}" min="0" max="100000"
                                                           class="form-control form-control-sm" style="width:80px" aria-label="{{ __('category::admin.display_order_for', ['name' => $category->tr('name')]) }}"
                                                           onchange="this.form.submit()">
                                                    <noscript><button class="btn btn-sm btn-outline-secondary">{{ __('category::admin.save') }}</button></noscript>
                                                </form>
                                            @else
                                                {{ localized_number($category->sort_order) }}
                                            @endcan
                                        </td>
                                        <td>
                                            @can('categories.edit')
                                                <form method="post" action="{{ route('admin.categories.toggle', $category) }}">
                                                    @csrf @method('patch')
                                                    <div class="form-check form-switch m-0">
                                                        <input class="form-check-input" type="checkbox" role="switch" @checked($category->is_active)
                                                               onchange="this.form.submit()" aria-label="{{ __('category::admin.active') }}">
                                                        <x-admin.status-badge :status="$category->is_active" />
                                                    </div>
                                                </form>
                                            @else
                                                <x-admin.status-badge :status="$category->is_active" />
                                            @endcan
                                        </td>
                                        <td class="text-end text-nowrap">
                                            @can('categories.edit')
                                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> {{ __('category::admin.edit') }}</a>
                                            @endcan
                                            @can('categories.delete')
                                                <button type="button" class="btn btn-sm btn-outline-danger js-category-delete"
                                                        data-bs-toggle="modal" data-bs-target="#categoryDeleteModal"
                                                        data-url="{{ route('admin.categories.destroy', $category) }}"
                                                        data-id="{{ $category->id }}" data-name="{{ $category->name }}"
                                                        data-count="{{ $category->products_count }}"
                                                        aria-label="{{ __('category::admin.delete') }}" title="{{ __('category::admin.delete') }}">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $categories->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@can('categories.delete')
<div class="modal fade" id="categoryDeleteModal" tabindex="-1" aria-labelledby="categoryDeleteLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content" id="categoryDeleteForm">
            @csrf @method('delete')
            <div class="modal-header">
                <h5 class="modal-title" id="categoryDeleteLabel">{{ __('category::admin.delete_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('category::admin.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">{!! __('category::admin.delete_confirm', ['name' => '<strong data-name></strong>']) !!}</p>
                <div data-reassign class="d-none">
                    <div class="alert alert-warning small mb-2">{!! __('category::admin.delete_has_products', ['count' => '<strong data-count></strong>']) !!}</div>
                    <label class="form-label" for="reassign_to">{{ __('category::admin.move_products_to') }}</label>
                    <select name="reassign_to" id="reassign_to" class="form-select">
                        <option value="">{{ __('category::admin.choose_category') }}</option>
                        @foreach ($allCategories as $option)
                            <option value="{{ $option->id }}">{{ $option->tr('name') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('category::admin.cancel') }}</button>
                <button type="submit" class="btn btn-danger">{{ __('category::admin.delete') }}</button>
            </div>
        </form>
    </div>
</div>
@endcan
@endsection

@push('custome-js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('categoryDeleteForm');
    if (!form) return;
    document.querySelectorAll('.js-category-delete').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var count = parseInt(btn.dataset.count, 10) || 0;
            var select = form.querySelector('#reassign_to');
            form.action = btn.dataset.url;
            form.querySelector('[data-name]').textContent = btn.dataset.name;
            form.querySelector('[data-count]').textContent = @json(app()->getLocale()) === 'bn' ? String(count).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : count;
            form.querySelector('[data-reassign]').classList.toggle('d-none', count === 0);
            select.required = count > 0;
            select.value = '';
            Array.prototype.forEach.call(select.options, function (opt) {
                opt.hidden = opt.value !== '' && opt.value === btn.dataset.id;
            });
        });
    });
});
</script>
@endpush
