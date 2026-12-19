<?php

namespace Modules\Courier\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Modules\Courier\Services\CourierManager;
use Modules\Courier\Steadfast\SteadfastProvider;

/** "Test connection" on Settings → Courier: calls Steadfast get_balance with the saved credentials. */
class CourierConnectionController extends Controller
{
    public function test(CourierManager $couriers): RedirectResponse
    {
        $provider = $couriers->provider();

        if (! $provider->isConfigured()) {
            return back()->with(['message' => __('courier::courier.flash.save_credentials_first', ['provider' => $provider->label()]), 'alert-type' => 'error']);
        }

        $balance = $provider instanceof SteadfastProvider ? $provider->balance() : null;
        $connected = $balance !== null || $provider->testConnection();

        if (! $connected) {
            return back()->with([
                'message' => __('courier::courier.flash.credentials_rejected', ['provider' => $provider->label()]),
                'alert-type' => 'error',
            ]);
        }

        $message = __('courier::courier.flash.connected', ['provider' => $provider->label()]);
        if ($balance !== null) {
            $message .= ' '.__('courier::courier.flash.balance', ['balance' => money($balance)]);
        }
        if (! $provider->isEnabled()) {
            $message .= ' '.__('courier::courier.flash.switched_off');
        }

        return back()->with(['message' => $message, 'alert-type' => 'success']);
    }
}
