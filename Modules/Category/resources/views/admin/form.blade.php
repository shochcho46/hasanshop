@extends('layouts.app')

@section('content')
@php($editing = $category->exists)
<x-admin.page-header :title="$editing ? __('category::admin.edit_category') : __('category::admin.new_category')"
    :breadcrumbs="[__('category::admin.categories') => route('admin.categories.index'), ($editing ? $category->tr('name') : __('category::admin.new')) => null]" />

<div class="app-content">
    <div class="container-fluid">
        <form method="post" enctype="multipart/form-data" novalidate
              action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($editing) @method('put') @endif

            @if ($errors->any())
                <div class="alert alert-danger">{{ __('category::admin.fix_errors') }}</div>
            @endif

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="card shadow-sm" style="border-radius:14px">
                        <div class="card-body">
                            <x-admin.form-field name="name" :label="__('category::admin.name')" :value="$category->name" required maxlength="120" />
                            <x-admin.form-field name="slug" :label="__('category::admin.slug')" :value="$category->slug" :help="__('category::admin.slug_help')" maxlength="140" />
                            <x-admin.form-field name="description" :label="__('category::admin.description')" type="textarea" :value="$category->description" rows="4" maxlength="2000" />
                        </div>
                    </div>

                    {{-- Bangla i18n: optional Bangla content, shown to visitors browsing in Bangla. --}}
                    @php($banglaOpen = filled(old('name_bn', $category->name_bn)) || filled(old('description_bn', $category->description_bn)) || $errors->hasAny(['name_bn', 'description_bn']))
                    <details class="card shadow-sm mt-4" style="border-radius:14px" @if ($banglaOpen) open @endif>
                        <summary class="card-header fw-medium" style="cursor:pointer">
                            <i class="bi bi-translate"></i> {{ __('category::admin.bangla_section') }}
                        </summary>
                        <div class="card-body" lang="bn">
                            <p class="form-text mt-0">{{ __('category::admin.bangla_help') }}</p>
                            <x-admin.form-field name="name_bn" :label="__('category::admin.name_bn')" :value="$category->name_bn" maxlength="120" />
                            <x-admin.form-field name="description_bn" :label="__('category::admin.description_bn')" type="textarea" :value="$category->description_bn" rows="4" maxlength="2000" />
                        </div>
                    </details>
                </div>
                <div class="col-lg-4">
                    <div class="card shadow-sm" style="border-radius:14px">
                        <div class="card-body">
                            <x-admin.image-upload name="image" :label="__('category::admin.image')" :current="$editing ? $category->imageUrl() : null"
                                                  remove-name="remove_image" :help="__('category::admin.image_help')" />

                            <x-admin.form-field name="sort_order" :label="__('category::admin.display_order')" type="number" :value="$category->sort_order" min="0" max="100000"
                                                :help="__('category::admin.display_order_help')" />

                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"
                                       @checked(old('is_active', $category->is_active ?? true))>
                                <label class="form-check-label" for="is_active">{{ __('category::admin.is_active') }}</label>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">{{ $editing ? __('category::admin.save_changes') : __('category::admin.create') }}</button>
                                <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">{{ __('category::admin.cancel') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
