<?php

namespace Modules\User\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\User\Http\Requests\UpdateProfileRequest;
use Modules\User\Services\CustomerService;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('user::account.profile', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, CustomerService $customers): RedirectResponse
    {
        $customers->updateProfile($request->user(), $request->validated());

        return redirect()->route('account.profile.edit')
            ->with(['message' => __('user::account.flash.profile_updated'), 'alert-type' => 'success']);
    }
}
