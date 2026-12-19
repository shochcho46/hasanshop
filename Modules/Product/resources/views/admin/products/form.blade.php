@extends('layouts.app')

@section('content')
@php($editing = $product->exists)
@php($symbol = setting('general.currency_symbol', '৳') ?: '৳')
<x-admin.page-header :title="$editing ? __('product::admin.edit_product') : __('product::admin.new_product')"
    :breadcrumbs="[__('product::admin.products') => route('admin.products.index'), ($editing ? $product->tr('name') : __('product::admin.new')) => null]" />

<div class="app-content">
    <div class="container-fluid">
        <form method="post" enctype="multipart/form-data" novalidate
              action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
            @csrf
            @if ($editing) @method('put') @endif

            @if ($errors->any())
                <div class="alert alert-danger">{{ __('product::admin.fix_errors') }}</div>
            @endif

            <div class="row g-4">
                {{-- Left: content --}}
                <div class="col-lg-7">
                    <div class="card shadow-sm" style="border-radius:14px">
                        <div class="card-body">
                            <x-admin.form-field name="name" :label="__('product::admin.name')" :value="$product->name" required maxlength="200" />
                            <x-admin.form-field name="category_id" :label="__('product::admin.category')" type="select" :value="$product->category_id" required
                                                :options="$categories->mapWithKeys(fn ($c) => [$c->id => $c->is_active ? $c->tr('name') : __('product::admin.inactive_suffix', ['name' => $c->tr('name')])])->all()"
                                                :placeholder="__('product::admin.choose_category')" />
                            <x-admin.form-field name="short_description" :label="__('product::admin.short_description')" type="textarea" :value="$product->short_description" rows="3" maxlength="1000"
                                                :help="__('product::admin.short_description_help')" />
                            <x-admin.form-field name="description" :label="__('product::admin.description')" type="textarea" :value="$product->description" rows="10" />
                            <div class="row">
                                <div class="col-md-6">
                                    <x-admin.form-field name="sku" :label="__('product::admin.sku_optional')" :value="$product->sku" maxlength="64" />
                                </div>
                                <div class="col-md-6">
                                    <x-admin.form-field name="slug" :label="__('product::admin.slug')" :value="$product->slug" maxlength="200" :help="__('product::admin.slug_help')" />
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Bangla i18n: optional Bangla content, shown to visitors browsing in Bangla. --}}
                    @php($banglaFields = ['name_bn', 'short_description_bn', 'description_bn'])
                    @php($banglaOpen = collect($banglaFields)->contains(fn ($f) => filled(old($f, $product->{$f}))) || $errors->hasAny($banglaFields))
                    <details class="card shadow-sm mt-4" style="border-radius:14px" @if ($banglaOpen) open @endif>
                        <summary class="card-header fw-medium" style="cursor:pointer">
                            <i class="bi bi-translate"></i> {{ __('product::admin.bangla_section') }}
                        </summary>
                        <div class="card-body" lang="bn">
                            <p class="form-text mt-0">{{ __('product::admin.bangla_help') }}</p>
                            <x-admin.form-field name="name_bn" :label="__('product::admin.name_bn')" :value="$product->name_bn" maxlength="200" />
                            <x-admin.form-field name="short_description_bn" :label="__('product::admin.short_description_bn')" type="textarea" :value="$product->short_description_bn" rows="3" maxlength="1000" />
                            <x-admin.form-field name="description_bn" :label="__('product::admin.description_bn')" type="textarea" :value="$product->description_bn" rows="10" />
                        </div>
                    </details>
                </div>

                {{-- Right: images, price, stock, status --}}
                <div class="col-lg-5">
                    <div class="card shadow-sm mb-4" style="border-radius:14px">
                        <div class="card-header"><div class="card-title">{{ __('product::admin.images') }}</div></div>
                        <div class="card-body">
                            <x-admin.image-upload name="main_image" :label="__('product::admin.main_image')" :current="$editing && $product->hasMedia('main') ? $product->imageUrl('card') : null"
                                                  remove-name="remove_main_image" :help="__('product::admin.main_image_help')" />

                            @if ($editing && count($gallery = $product->galleryImages()))
                                <div class="mb-2 fw-medium small">{{ __('product::admin.gallery') }}</div>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    @foreach ($gallery as $image)
                                        <label class="position-relative d-inline-block text-center small">
                                            <img src="{{ $image['thumb'] }}" alt="" width="72" height="72" class="rounded-2 d-block" style="object-fit:cover">
                                            <input type="checkbox" class="form-check-input mt-1" name="remove_gallery[]" value="{{ $image['id'] }}"> {{ __('product::admin.delete_image') }}
                                        </label>
                                    @endforeach
                                </div>
                            @endif

                            <x-admin.image-upload name="gallery[]" :label="__('product::admin.add_gallery')" multiple :help="__('product::admin.add_gallery_help')" />
                        </div>
                    </div>

                    <div class="card shadow-sm mb-4" style="border-radius:14px">
                        <div class="card-header"><div class="card-title">{{ __('product::admin.price') }}</div></div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-6">
                                    <x-admin.form-field name="regular_price" :label="__('product::admin.regular_price')" type="text" inputmode="decimal" :prefix="$symbol" :value="$product->regular_price" required data-price="regular" />
                                </div>
                                <div class="col-6">
                                    <x-admin.form-field name="selling_price" :label="__('product::admin.selling_price')" type="text" inputmode="decimal" :prefix="$symbol" :value="$product->selling_price" required data-price="selling" />
                                </div>
                            </div>
                            <div class="alert alert-light border small py-2" data-discount-preview aria-live="polite">{{ __('product::admin.js.enter_prices') }}</div>
                            <x-admin.form-field name="cost_price" :label="__('product::admin.cost_price')" type="text" inputmode="decimal" :prefix="$symbol" :value="$product->cost_price"
                                                :help="__('product::admin.cost_price_help')" />
                        </div>
                    </div>

                    @if ($inventoryEnabled)
                        <div class="card shadow-sm mb-4" style="border-radius:14px">
                            <div class="card-header"><div class="card-title">{{ __('product::admin.stock') }}</div></div>
                            <div class="card-body">
                                <input type="hidden" name="track_stock" value="0">
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" role="switch" id="track_stock" name="track_stock" value="1"
                                           @checked(old('track_stock', $product->track_stock ?? true)) data-track-stock>
                                    <label class="form-check-label" for="track_stock">{{ __('product::admin.track_stock') }}</label>
                                </div>
                                <div data-stock-fields>
                                    <div class="row">
                                        <div class="col-6">
                                            <x-admin.form-field name="stock_quantity" :label="__('product::admin.stock_quantity')" type="number" min="0" max="1000000"
                                                                :value="$product->stock_quantity ?? 0"
                                                                :help="$editing ? __('product::admin.stock_quantity_help') : null" />
                                        </div>
                                        <div class="col-6">
                                            <x-admin.form-field name="low_stock_threshold" :label="__('product::admin.low_stock_threshold')" type="number" min="0" max="100000"
                                                                :value="$product->low_stock_threshold" :placeholder="__('product::admin.low_stock_default', ['count' => $defaultLowStock])" />
                                        </div>
                                    </div>
                                    @if ($editing)
                                        @can('inventory.view')
                                            <a href="{{ route('admin.inventory.movements', $product) }}" class="small"><i class="bi bi-clock-history"></i> {{ __('product::admin.stock_history') }}</a>
                                        @endcan
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="card shadow-sm" style="border-radius:14px">
                        <div class="card-body">
                            <input type="hidden" name="is_active" value="0">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true))>
                                <label class="form-check-label" for="is_active">{{ __('product::admin.is_active') }}</label>
                            </div>
                            <input type="hidden" name="is_featured" value="0">
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))>
                                <label class="form-check-label" for="is_featured">{{ __('product::admin.is_featured') }}</label>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary">{{ $editing ? __('product::admin.save_changes') : __('product::admin.create') }}</button>
                                <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">{{ __('product::admin.cancel') }}</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('custome-js')
<script>
// Display-only discount preview. The server recalculates everything with PricingService.
document.addEventListener('DOMContentLoaded', function () {
    var regular = document.querySelector('[data-price="regular"]');
    var selling = document.querySelector('[data-price="selling"]');
    var out = document.querySelector('[data-discount-preview]');
    var symbol = @json($symbol);
    var i18n = @json(__('product::admin.js'));
    var bn = @json(app()->getLocale() === 'bn');
    function digits(s) { return bn ? String(s).replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : String(s); }
    function t(key, params) {
        var s = i18n[key] || '';
        Object.keys(params || {}).forEach(function (k) { s = s.split(':' + k).join(params[k]); });
        return s;
    }

    function toPaisa(v) {
        var m = String(v || '').replace(/,/g, '').trim().match(/^(\d+)(?:\.(\d{1,2}))?$/);
        if (!m) return null;
        return parseInt(m[1], 10) * 100 + parseInt((m[2] || '0').padEnd(2, '0'), 10);
    }
    function fmt(p) {
        var whole = Math.floor(p / 100), frac = p % 100;
        return symbol + digits(whole.toLocaleString('en') + (frac ? '.' + String(frac).padStart(2, '0') : ''));
    }
    function update() {
        var r = toPaisa(regular.value), s = toPaisa(selling.value);
        out.className = 'alert border small py-2 ';
        if (r === null || s === null) { out.className += 'alert-light'; out.textContent = t('enter_prices'); return; }
        if (s > r) { out.className += 'alert-danger'; out.textContent = t('selling_too_high'); return; }
        if (s === r || r === 0) { out.className += 'alert-light'; out.textContent = t('no_discount', { price: fmt(s) }); return; }
        var d = r - s, pct = Math.floor((d * 100 * 2 + r) / (r * 2));
        out.className += 'alert-success';
        out.textContent = t('discount', { amount: fmt(d), percent: digits(pct), price: fmt(s) });
    }
    [regular, selling].forEach(function (el) { el && el.addEventListener('input', update); });
    if (regular && selling) update();

    var track = document.querySelector('[data-track-stock]');
    var fields = document.querySelector('[data-stock-fields]');
    function toggleStock() { if (track && fields) fields.style.display = track.checked ? '' : 'none'; }
    track && track.addEventListener('change', toggleStock);
    toggleStock();
});
</script>
@endpush
