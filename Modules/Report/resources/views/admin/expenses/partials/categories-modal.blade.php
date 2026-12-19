{{-- Inline expense-category management: list, add, rename / flag, delete (only when unused). --}}
@php($catErrors = $errors->expenseCategory)
<div class="modal fade" id="expenseCategoriesModal" tabindex="-1" aria-labelledby="expenseCategoriesLabel" aria-hidden="true"
     @if ($catErrors->any()) data-open-on-load @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="expenseCategoriesLabel">{{ __('report::expenses.cat.title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('report::expenses.cat.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="small text-body-secondary">
                    {!! __('report::expenses.cat.help') !!}
                </p>

                @if ($catErrors->any())
                    <div class="alert alert-danger small">{{ $catErrors->first() }}</div>
                @endif

                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr><th>{{ __('report::expenses.cat.col_name') }}</th><th>{{ __('report::expenses.cat.col_type') }}</th><th class="text-center">{{ __('report::expenses.cat.col_expenses') }}</th><th>{{ __('report::expenses.cat.col_status') }}</th><th class="text-end">{{ __('report::expenses.cat.col_actions') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($categories as $category)
                                <tr>
                                    <td class="fw-medium">{{ $category->display_name }}</td>
                                    <td>@if ($category->is_delivery_expense)<span class="badge text-bg-info">{{ __('report::expenses.cat.delivery_expense') }}</span>@else<span class="badge text-bg-light">{{ __('report::expenses.cat.operating') }}</span>@endif</td>
                                    <td class="text-center">{{ localized_number($category->expenses_count) }}</td>
                                    <td><x-admin.status-badge :status="$category->is_active" /></td>
                                    <td class="text-end text-nowrap">
                                        @can('expenses.edit')
                                            <button type="button" class="btn btn-sm btn-outline-primary js-cat-edit"
                                                    data-url="{{ route('admin.expenses.categories.update', $category) }}"
                                                    data-name="{{ $category->name }}"
                                                    data-delivery="{{ $category->is_delivery_expense ? 1 : 0 }}"
                                                    data-active="{{ $category->is_active ? 1 : 0 }}">
                                                <i class="bi bi-pencil"></i> {{ __('report::expenses.cat.rename') }}
                                            </button>
                                        @endcan
                                        @can('expenses.delete')
                                            @if ($category->expenses_count === 0)
                                                <form method="post" action="{{ route('admin.expenses.categories.destroy', $category) }}" class="d-inline"
                                                      onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('report::expenses.cat.delete_confirm')) }});">
                                                    @csrf @method('delete')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="{{ __('report::expenses.delete_label', ['name' => $category->display_name]) }}"><i class="bi bi-trash"></i></button>
                                                </form>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="{{ __('report::expenses.cat.in_use', ['count' => localized_number($category->expenses_count)]) }}"><i class="bi bi-trash"></i></button>
                                            @endif
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @canany(['expenses.create', 'expenses.edit'])
                    <form method="post" action="{{ route('admin.expenses.categories.store') }}" id="expenseCategoryForm"
                          data-store-url="{{ route('admin.expenses.categories.store') }}" class="border rounded-3 p-3 bg-body-tertiary">
                        @csrf
                        <input type="hidden" name="_method" value="POST" data-method>
                        <div class="fw-semibold mb-2" data-form-title>{{ __('report::expenses.cat.add_title') }}</div>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label small" for="cat_name">{{ __('report::expenses.cat.name') }}</label>
                                <input type="text" id="cat_name" name="name" maxlength="80" required class="form-control @if ($catErrors->has('name')) is-invalid @endif"
                                       value="{{ old('name') }}">
                                @if ($catErrors->has('name'))<div class="invalid-feedback">{{ $catErrors->first('name') }}</div>@endif
                            </div>
                            <div class="col-md-3">
                                <div class="form-check">
                                    <input type="hidden" name="is_delivery_expense" value="0">
                                    <input class="form-check-input" type="checkbox" name="is_delivery_expense" value="1" id="cat_delivery" @checked(old('is_delivery_expense'))>
                                    <label class="form-check-label small" for="cat_delivery">{{ __('report::expenses.cat.delivery_expense') }}</label>
                                </div>
                                <div class="form-check">
                                    <input type="hidden" name="is_active" value="0">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="cat_active" @checked(old('is_active', true))>
                                    <label class="form-check-label small" for="cat_active">{{ __('report::expenses.cat.active') }}</label>
                                </div>
                            </div>
                            <div class="col-md-4 text-md-end">
                                <button type="button" class="btn btn-link btn-sm d-none" data-cancel-edit>{{ __('report::expenses.cat.cancel') }}</button>
                                <button type="submit" class="btn btn-primary" data-submit>{{ __('report::expenses.cat.add') }}</button>
                            </div>
                        </div>
                    </form>
                @endcanany
            </div>
        </div>
    </div>
</div>

@php($expenseCatI18n = ['addTitle' => __('report::expenses.cat.add_title'), 'add' => __('report::expenses.cat.add'), 'renameTitle' => __('report::expenses.cat.rename_title'), 'save' => __('report::expenses.cat.save')])
@push('custome-js')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var i18n = @json($expenseCatI18n);
    var modal = document.getElementById('expenseCategoriesModal');
    var form = document.getElementById('expenseCategoryForm');
    if (modal && modal.hasAttribute('data-open-on-load') && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
    if (!form) return;
    var method = form.querySelector('[data-method]');
    function reset() {
        form.action = form.dataset.storeUrl;
        method.value = 'POST';
        form.querySelector('[data-form-title]').textContent = i18n.addTitle;
        form.querySelector('[data-submit]').textContent = i18n.add;
        form.querySelector('[data-cancel-edit]').classList.add('d-none');
        form.reset();
    }
    document.querySelectorAll('.js-cat-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            form.action = btn.dataset.url;
            method.value = 'PUT';
            form.querySelector('#cat_name').value = btn.dataset.name;
            form.querySelector('#cat_delivery').checked = btn.dataset.delivery === '1';
            form.querySelector('#cat_active').checked = btn.dataset.active === '1';
            form.querySelector('[data-form-title]').textContent = i18n.renameTitle.replace(':name', btn.dataset.name);
            form.querySelector('[data-submit]').textContent = i18n.save;
            form.querySelector('[data-cancel-edit]').classList.remove('d-none');
            form.querySelector('#cat_name').focus();
        });
    });
    form.querySelector('[data-cancel-edit]').addEventListener('click', reset);
});
</script>
@endpush
