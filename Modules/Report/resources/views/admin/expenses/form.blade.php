@extends('layouts.app')

@section('content')
@php($editing = $expense->exists)
<x-admin.page-header :title="$editing ? __('report::expenses.edit') : __('report::expenses.new')" :breadcrumbs="[__('report::expenses.title') => route('admin.expenses.index'), ($editing ? __('report::expenses.crumb_edit') : __('report::expenses.crumb_new')) => null]">
    <x-slot:actions>
        <a href="{{ route('admin.expenses.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> {{ __('report::expenses.title') }}</a>
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        <form method="post" enctype="multipart/form-data"
              action="{{ $editing ? route('admin.expenses.update', $expense) : route('admin.expenses.store') }}">
            @csrf
            @if ($editing) @method('put') @endif

            <div class="row g-3">
                <div class="col-lg-8">
                    <div class="card shadow-sm" style="border-radius:14px">
                        <div class="card-body">
                            <x-admin.form-field name="title" :label="__('report::expenses.form.title')" :value="$expense->title" required maxlength="150" :placeholder="__('report::expenses.form.title_placeholder')" />

                            <div class="row">
                                <div class="col-md-6">
                                    <x-admin.form-field name="expense_category_id" :label="__('report::expenses.form.category')" type="select" required
                                        :value="$expense->expense_category_id" :placeholder="__('report::expenses.form.choose_category')"
                                        :options="$categories->mapWithKeys(fn ($c) => [$c->id => $c->is_delivery_expense ? __('report::expenses.form.delivery_suffix', ['name' => $c->display_name]) : $c->display_name])->all()" />
                                </div>
                                <div class="col-md-3">
                                    <x-admin.form-field name="amount" :label="__('report::expenses.form.amount')" prefix="৳" inputmode="decimal" required
                                        :value="$expense->amount !== null ? \App\Support\Money::of((string) $expense->amount)->toDecimal() : null" placeholder="0.00" />
                                </div>
                                <div class="col-md-3">
                                    <x-admin.form-field name="expense_date" :label="__('report::expenses.form.date')" type="date" required
                                        :value="$expense->expense_date?->toDateString()" :max="now()->toDateString()" />
                                </div>
                            </div>

                            <x-admin.form-field name="description" :label="__('report::expenses.form.description')" type="textarea" :value="$expense->description" rows="3" maxlength="2000" />
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm" style="border-radius:14px">
                        <div class="card-body">
                            <label class="form-label fw-medium" for="attachment">{{ __('report::expenses.form.attachment') }}</label>
                            @if ($editing && ($media = $expense->attachment()))
                                <div class="small mb-2">
                                    <i class="bi bi-paperclip"></i>
                                    <a href="{{ route('admin.expenses.attachment', $expense) }}" target="_blank" rel="noopener">{{ $media->file_name }}</a>
                                    <span class="text-body-secondary">({{ $media->human_readable_size }})</span>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="remove_attachment" value="1" id="remove_attachment">
                                    <label class="form-check-label small" for="remove_attachment">{{ __('report::expenses.form.remove_attachment') }}</label>
                                </div>
                            @endif
                            <input type="file" name="attachment" id="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp"
                                   class="form-control @error('attachment') is-invalid @enderror">
                            <div class="form-text">{{ __('report::expenses.form.attachment_help') }}</div>
                            @error('attachment')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="d-grid mt-3">
                        <button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-check2"></i> {{ $editing ? __('report::expenses.form.save_changes') : __('report::expenses.form.save') }}</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
