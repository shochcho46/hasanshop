<?php

namespace Modules\User\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\User\Http\Requests\ChangePasswordRequest;
use Modules\User\Services\CustomerService;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('user::account.password');
    }

    public function update(ChangePasswordRequest $request, CustomerService $customers): RedirectResponse
    {
        $customers->changePassword($request->user(), $request->validated('password'));

        // Keep this browser signed in with a fresh session id.
        $request->session()->regenerate();

        return redirect()->route('account.password.edit')
            ->with(['message' => __('user::account.flash.password_changed'), 'alert-type' => 'success']);
    }
}
