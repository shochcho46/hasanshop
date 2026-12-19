<?php

namespace Modules\User\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\User\Http\Requests\SendPhoneCodeRequest;
use Modules\User\Http\Requests\VerifyPhoneCodeRequest;
use Modules\User\Services\GuestOrderClaimService;
use Modules\User\Services\PhoneVerificationService;

/**
 * Verify the account's mobile number (or change it) with an SMS code. A successful verification
 * links guest orders placed with that number (GuestOrderClaimService).
 */
class PhoneVerificationController extends Controller
{
    public function __construct(private readonly PhoneVerificationService $verification) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('user::account.phone', [
            'user' => $user,
            'pendingPhone' => $this->verification->pendingPhone($user),
            'smsConfigured' => filled(config('services.sms.key')),
        ]);
    }

    public function send(SendPhoneCodeRequest $request): RedirectResponse
    {
        $result = $this->verification->sendCode($request->user(), $request->validated('new_phone'));

        return match ($result) {
            'sent' => redirect()->route('account.phone.show')->with(['message' => __('user::account.flash.code_sent'), 'alert-type' => 'success']),
            'already_verified' => redirect()->route('account.phone.show')->with(['message' => __('user::account.flash.already_verified'), 'alert-type' => 'info']),
            'taken' => back()->withInput()->withErrors(['new_phone' => __('user::account.flash.phone_taken')]),
            'limit' => back()->withInput()->withErrors(['new_phone' => __('user::account.flash.too_many_codes')]),
            default => back()->withInput()->withErrors(['new_phone' => __('user::account.flash.invalid_phone')]),
        };
    }

    public function confirm(VerifyPhoneCodeRequest $request, GuestOrderClaimService $claims): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->verification->confirm($user, $request->validated('code'));

        if ($result === 'no_pending') {
            return redirect()->route('account.phone.show')->withErrors(['code' => __('user::account.flash.request_code_first')]);
        }

        if ($result === 'taken') {
            return redirect()->route('account.phone.show')->withErrors(['code' => __('user::account.flash.phone_taken')]);
        }

        if ($result !== 'verified') {
            return back()->withErrors(['code' => __('user::account.flash.wrong_code')]);
        }

        $linked = $claims->claimGuestOrders($user->refresh());
        $message = __('user::account.flash.phone_verified').($linked > 0 ? ' '.trans_choice('user::account.flash.orders_linked', $linked, ['count' => localized_number($linked)]) : '');

        return redirect()->route('account.dashboard')->with(['message' => $message, 'alert-type' => 'success']);
    }
}
