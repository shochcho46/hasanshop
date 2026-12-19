<?php

namespace Modules\Courier\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Modules\Courier\Contracts\CourierProvider;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Services\CourierManager;

/** The courier account an admin tool page works with (?account=ID, else the default account). */
trait InteractsWithCourierAccount
{
    protected function account(Request $request, CourierManager $couriers): CourierAccount
    {
        $id = $request->integer('account');

        return $couriers->resolveAccount($id > 0 ? $id : null);
    }

    /**
     * The account's provider, or 404 when its courier company does not offer the feature.
     *
     * @template T
     *
     * @param  class-string<T>  $capability
     * @return CourierProvider&T
     */
    protected function capable(CourierManager $couriers, CourierAccount $account, string $capability): CourierProvider
    {
        $provider = $couriers->forAccount($account);

        abort_unless($provider instanceof $capability, 404, __('courier::accounts.errors.unsupported'));

        return $provider;
    }

    /** @return Collection<int, CourierAccount> saved accounts for the switcher (empty before any is saved) */
    protected function switcherAccounts(CourierManager $couriers): Collection
    {
        return $couriers->accountsAvailable()
            ? CourierAccount::query()->orderByDesc('is_default')->orderBy('name')->get()
            : collect();
    }

    /** Query string that keeps the selected account on links and forms. */
    protected function accountQuery(CourierAccount $account): array
    {
        return $account->isLegacy() ? [] : ['account' => $account->id];
    }
}
