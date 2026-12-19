{{--
    Account picker for the courier tool pages: @include('courier::admin.partials.account-switcher', ['route' => 'admin.courier.dashboard'])
    Needs $account (current) and $accounts (saved accounts). Hidden when there is only one choice.
--}}
@if ($accounts->count() > 1)
    <form method="get" action="{{ route($route, $routeParams ?? []) }}" class="d-flex align-items-center gap-2 mb-3">
        <label class="small text-body-secondary mb-0" for="courier-account-switch">{{ __('courier::accounts.account') }}</label>
        <select id="courier-account-switch" name="account" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            @foreach ($accounts as $option)
                <option value="{{ $option->id }}" @selected($option->id === $account->id)>
                    {{ $option->name }} ({{ $option->driverLabel() }}){{ $option->is_default ? ' · '.__('courier::accounts.accounts.default') : '' }}{{ $option->is_active ? '' : ' · '.__('courier::accounts.accounts.inactive') }}
                </option>
            @endforeach
        </select>
        <noscript><button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('courier::accounts.switch') }}</button></noscript>
    </form>
@else
    <p class="small text-body-secondary mb-3"><i class="bi bi-person-badge"></i> {{ __('courier::accounts.account') }}: <strong>{{ $account->name }}</strong></p>
@endif
