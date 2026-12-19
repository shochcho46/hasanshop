<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Courier\Exceptions\CourierException;
use Modules\Courier\Http\Requests\CourierAccountRequest;
use Modules\Courier\Models\CourierAccount;
use Modules\Courier\Services\CourierAccountService;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Steadfast\SteadfastClient;

/** Admin → Courier → Accounts: add, edit, delete, default, test, webhook token, import from Settings. */
class CourierAccountController extends Controller
{
    public function __construct(
        private readonly CourierAccountService $accounts,
        private readonly CourierManager $couriers,
    ) {}

    public function index(): View
    {
        $accounts = CourierAccount::query()->withCount('shipments')->orderByDesc('is_default')->orderBy('name')->get();
        $legacy = $this->couriers->legacyAccount();
        $legacyConfigured = $this->couriers->forAccount($legacy)->isConfigured();

        return view('courier::admin.accounts.index', [
            'accounts' => $accounts,
            'drivers' => CourierManager::DRIVERS,
            'legacyConfigured' => $legacyConfigured,
            'webhookUrl' => route('webhooks.steadfast'),
        ]);
    }

    public function create(): View
    {
        return view('courier::admin.accounts.form', [
            'account' => new CourierAccount(['driver' => CourierAccount::DRIVER_STEADFAST, 'is_active' => true]),
            'drivers' => CourierManager::DRIVERS,
            'defaultBaseUrl' => SteadfastClient::DEFAULT_BASE_URL,
        ]);
    }

    public function store(CourierAccountRequest $request): RedirectResponse
    {
        $account = $this->accounts->create($request->accountData());

        return redirect()->route('admin.courier.accounts.index')
            ->with('courier_new_token', ['name' => $account->name, 'token' => $account->webhook_token])
            ->with(['message' => __('courier::accounts.flash.created', ['name' => $account->name]), 'alert-type' => 'success']);
    }

    public function edit(CourierAccount $account): View
    {
        return view('courier::admin.accounts.form', [
            'account' => $account,
            'drivers' => CourierManager::DRIVERS,
            'defaultBaseUrl' => SteadfastClient::DEFAULT_BASE_URL,
        ]);
    }

    public function update(CourierAccountRequest $request, CourierAccount $account): RedirectResponse
    {
        $account = $this->accounts->update($account, $request->accountData());

        return redirect()->route('admin.courier.accounts.index')
            ->with(['message' => __('courier::accounts.flash.updated', ['name' => $account->name]), 'alert-type' => 'success']);
    }

    public function destroy(CourierAccount $account): RedirectResponse
    {
        try {
            $this->accounts->delete($account);
        } catch (CourierException $e) {
            return back()->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        }

        return redirect()->route('admin.courier.accounts.index')
            ->with(['message' => __('courier::accounts.flash.deleted'), 'alert-type' => 'success']);
    }

    public function makeDefault(CourierAccount $account): RedirectResponse
    {
        $account = $this->accounts->makeDefault($account);

        return back()->with(['message' => __('courier::accounts.flash.default', ['name' => $account->name]), 'alert-type' => 'success']);
    }

    public function regenerateToken(CourierAccount $account): RedirectResponse
    {
        $token = $this->accounts->regenerateWebhookToken($account);

        return back()
            ->with('courier_new_token', ['name' => $account->name, 'token' => $token])
            ->with(['message' => __('courier::accounts.flash.token', ['name' => $account->name]), 'alert-type' => 'success']);
    }

    public function import(): RedirectResponse
    {
        $account = $this->accounts->importFromSettings();

        if ($account === null) {
            return back()->with(['message' => __('courier::accounts.flash.nothing_to_import'), 'alert-type' => 'warning']);
        }

        return redirect()->route('admin.courier.accounts.index')
            ->with(['message' => __('courier::accounts.flash.imported', ['name' => $account->name]), 'alert-type' => 'success']);
    }

    public function test(CourierAccount $account): RedirectResponse
    {
        $result = $this->accounts->test($account);

        if ($result['connected']) {
            $message = __('courier::accounts.flash.test_ok', ['name' => $account->name]);

            if ($result['balance'] !== null) {
                $message .= __('courier::accounts.flash.test_balance', ['balance' => money($result['balance'])]);
            }

            return back()->with(['message' => $message, 'alert-type' => 'success']);
        }

        $message = __('courier::accounts.flash.test_failed', ['name' => $account->name, 'error' => (string) $result['error']]);

        if (! $result['reachable']) {
            $message .= __('courier::accounts.flash.test_unreachable');
        }

        return back()->with(['message' => $message, 'alert-type' => 'error']);
    }
}
