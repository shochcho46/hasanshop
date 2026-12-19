@extends('layouts.app')

@section('content')
<x-admin.page-header :title="__('report::expenses.title')" :subtitle="__('report::expenses.subtitle')" :breadcrumbs="[__('report::expenses.title') => null]">
    <x-slot:actions>
        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#expenseCategoriesModal">
            <i class="bi bi-tags"></i> {{ __('report::expenses.categories') }}
        </button>
        @can('expenses.create')
            <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> {{ __('report::expenses.new') }}</a>
        @endcan
    </x-slot:actions>
</x-admin.page-header>

<div class="app-content">
    <div class="container-fluid">
        @if ($errors->expenseCategory->any())
            <div class="alert alert-danger">{{ $errors->expenseCategory->first() }}</div>
        @endif

        <div class="card shadow-sm" style="border-radius:14px">
            <div class="card-body">
                <x-admin.filter-bar :action="route('admin.expenses.index')" :reset-url="route('admin.expenses.index')">
                    <div class="col-md-3">
                        <label class="form-label small" for="q">{{ __('report::expenses.search') }}</label>
                        <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="{{ __('report::expenses.search_placeholder') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small" for="category">{{ __('report::expenses.category') }}</label>
                        <select id="category" name="category" class="form-select">
                            <option value="">{{ __('report::expenses.all_categories') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="from">{{ __('report::expenses.from') }}</label>
                        <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small" for="to">{{ __('report::expenses.to') }}</label>
                        <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
                    </div>
                </x-admin.filter-bar>

                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif

                @if ($expenses->isEmpty())
                    <x-admin.empty-state :title="__('report::expenses.empty_title')" icon="bi bi-wallet2"
                        :message="__('report::expenses.empty_message')">
                        @can('expenses.create')
                            <a href="{{ route('admin.expenses.create') }}" class="btn btn-primary btn-sm">{{ __('report::expenses.new') }}</a>
                        @endcan
                    </x-admin.empty-state>
                @else
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('report::expenses.col_date') }}</th>
                                    <th>{{ __('report::expenses.col_title') }}</th>
                                    <th>{{ __('report::expenses.col_category') }}</th>
                                    <th class="text-end">{{ __('report::expenses.col_amount') }}</th>
                                    <th>{{ __('report::expenses.col_receipt') }}</th>
                                    <th>{{ __('report::expenses.col_recorded_by') }}</th>
                                    <th class="text-end">{{ __('report::expenses.col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($expenses as $expense)
                                    <tr>
                                        <td class="text-nowrap small">{{ localized_date($expense->expense_date) }}</td>
                                        <td>
                                            <div class="fw-medium">{{ $expense->title }}</div>
                                            @if ($expense->description)
                                                <div class="small text-body-secondary">{{ \Illuminate\Support\Str::limit($expense->description, 90) }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge text-bg-light">{{ $expense->category?->display_name }}</span>
                                            @if ($expense->category?->is_delivery_expense)
                                                <span class="badge text-bg-info" title="{{ __('report::expenses.delivery_badge_title') }}">{{ __('report::expenses.delivery_badge') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end fw-semibold text-nowrap">{{ money($expense->amount) }}</td>
                                        <td>
                                            @if ($expense->attachment())
                                                <a href="{{ route('admin.expenses.attachment', $expense) }}" target="_blank" rel="noopener" class="small">
                                                    <i class="bi bi-paperclip"></i> {{ __('report::expenses.view') }}
                                                </a>
                                            @else
                                                <span class="text-body-secondary small">—</span>
                                            @endif
                                        </td>
                                        <td class="small">{{ $expense->createdBy?->name ?? '—' }}</td>
                                        <td class="text-end text-nowrap">
                                            @can('expenses.edit')
                                                <a href="{{ route('admin.expenses.edit', $expense) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> {{ __('report::expenses.edit_button') }}</a>
                                            @endcan
                                            @can('expenses.delete')
                                                <form method="post" action="{{ route('admin.expenses.destroy', $expense) }}" class="d-inline"
                                                      onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('report::expenses.delete_confirm')) }});">
                                                    @csrf @method('delete')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="{{ __('report::expenses.delete_label', ['name' => $expense->title]) }}"><i class="bi bi-trash"></i></button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="3">{{ __('report::expenses.total_for_view', ['count' => trans_choice('report::expenses.count', $count, ['count' => localized_number($count)])]) }}</th>
                                    <th class="text-end text-nowrap" data-total>{{ money($total) }}</th>
                                    <th colspan="3"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    <div class="mt-3">{{ $expenses->links('pagination::bootstrap-5') }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@include('report::admin.expenses.partials.categories-modal')
@endsection
