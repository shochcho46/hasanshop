@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('product::inventory.stock_history')" :breadcrumbs="[__('product::inventory.inventory') => route('admin.inventory.index'), $product->tr('name') => null]">
    <x-slot:subtitle>{{ $product->tr('name') }} @if ($product->trashed())<span class="badge text-bg-secondary">{{ __('product::inventory.deleted_badge') }}</span>@endif</x-slot:subtitle>
    <x-slot:actions>
        @can('inventory.adjust')
            <button type="button" class="btn btn-primary js-adjust" data-bs-toggle="modal" data-bs-target="#adjustModal"
                    data-url="{{ route('admin.inventory.adjust', $product) }}" data-name="{{ $product->tr('name') }}" data-stock="{{ $product->stock_quantity }}">
                <i class="bi bi-plus-slash-minus"></i> {{ __('product::inventory.adjust_stock') }}
            </button>
        @endcan
        <a href="{{ route('admin.inventory.index') }}" class="btn btn-outline-secondary">{{ __('product::inventory.back') }}</a>
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        <div class="row g-3 mb-3">
            <div class="col-sm-4"><x-admin.stat-card :title="__('product::inventory.in_stock_now')" :value="localized_number($product->stock_quantity)" icon="bi bi-box-seam" /></div>
            <div class="col-sm-4"><x-admin.stat-card :title="__('product::inventory.state')" :value="$product->availability()->label()" icon="bi bi-activity" variant="info" /></div>
            <div class="col-sm-4"><x-admin.stat-card :title="__('product::inventory.sold_all_time')" :value="localized_number($product->sold_count)" icon="bi bi-bag-check" variant="success" /></div>
        </div>

        @if ($errors->has('quantity'))
            <div class="alert alert-danger">{{ $errors->first('quantity') }}</div>
        @endif

        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                @if ($movements->isEmpty())
                    <x-admin.empty-state :title="__('product::inventory.no_movements')" icon="bi bi-clock-history" />
                @else
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('product::inventory.col_date') }}</th>
                                    <th>{{ __('product::inventory.col_type') }}</th>
                                    <th class="text-end">{{ __('product::inventory.col_change') }}</th>
                                    <th class="text-end">{{ __('product::inventory.col_stock_after') }}</th>
                                    <th>{{ __('product::inventory.col_reference') }}</th>
                                    <th>{{ __('product::inventory.col_note') }}</th>
                                    <th>{{ __('product::inventory.col_by') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($movements as $movement)
                                    <tr>
                                        <td class="small text-nowrap">{{ $movement->created_at ? localized_date($movement->created_at, 'd M Y, h:i A') : '' }}</td>
                                        <td><span class="badge text-bg-light">{{ $movement->type->label() }}</span></td>
                                        <td class="text-end fw-semibold {{ $movement->quantity_change < 0 ? 'text-danger' : 'text-success' }}">
                                            {{ $movement->quantity_change > 0 ? '+' : '' }}{{ localized_number($movement->quantity_change) }}
                                        </td>
                                        <td class="text-end">{{ localized_number($movement->stock_after) }}</td>
                                        <td class="small">
                                            @if ($movement->reference_type)
                                                @php($refType = class_basename($movement->reference_type))
                                                {{ \Illuminate\Support\Facades\Lang::has('product::inventory.reference_types.'.$refType) ? __('product::inventory.reference_types.'.$refType) : $refType }} #{{ $movement->reference_id }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="small">{{ $movement->note }}</td>
                                        <td class="small">{{ $movement->createdBy?->name ?? __('product::inventory.system') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-3">{{ $movements->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@can('inventory.adjust')
    @include('product::admin.inventory.partials.adjust-modal')
@endcan
@endsection
