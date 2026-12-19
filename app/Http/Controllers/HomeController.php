<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesOtpPasswordReset;
use App\Models\Country;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Laravel\Socialite\Facades\Socialite;
use Modules\User\Http\Requests\CustomerLoginRequest;
use Modules\User\Http\Requests\RegisterCustomerRequest;
use Modules\User\Services\CustomerService;

class HomeController extends Controller
{
    use HandlesOtpPasswordReset;

    public function __construct()
    {
        // Customer login: 5 attempts per minute per IP + identifier (limiter defined in UserServiceProvider).
        $this->middleware('throttle:customer-login')->only(['validateLogin']);
        $this->middleware('throttle:otp')->only(['searchUser', 'userOtpLoad', 'validateUserOtp', 'updateUserPassword']);
    }

    /** Legacy customer dashboard URL (route "user.dashboard"): the account area replaced it. */
    public function dashboard(Request $request): RedirectResponse
    {
        return redirect()->route('account.dashboard');
    }

    public function login()
    {
        return view('auth.login', [
            'registrationEnabled' => CustomerService::registrationEnabled(),
        ]);
    }

    public function registration()
    {
        if (! CustomerService::registrationEnabled()) {
            return redirect()->route('login')->with($this->toast(__('user::auth.flash.registration_closed'), 'error'));
        }

        return view('auth.register');
    }

    /** Customer login by mobile number (any accepted format) or email, plus password. */
    public function validateLogin(CustomerLoginRequest $request, CustomerService $customers)
    {
        $user = $customers->attempt($request->input('email_or_phone'), $request->input('password'));

        // One generic message for unknown account / wrong password (no account enumeration).
        if (! $user) {
            return back()
                ->withInput($request->only('email_or_phone', 'remember'))
                ->withErrors(['email_or_phone' => __('user::auth.flash.failed')]);
        }

        if (! $user->isActive()) {
            return back()
                ->withInput($request->only('email_or_phone'))
                ->withErrors(['email_or_phone' => __('user::auth.flash.disabled')]);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('account.dashboard'))->with($this->toast(__('user::auth.flash.welcome_back', ['name' => $user->name])));
    }

    /** Registration: name, mobile and password (email optional). Guest orders are NOT linked here. */
    public function storRegistration(RegisterCustomerRequest $request, CustomerService $customers)
    {
        if (! CustomerService::registrationEnabled()) {
            return redirect()->route('login')->with($this->toast(__('user::auth.flash.registration_closed'), 'error'));
        }

        $user = $customers->register($request->validated());

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('account.dashboard')->with($this->toast(__('user::auth.flash.welcome_new', ['name' => $user->name])));
    }

    public function googleOauthLoad()
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return redirect()->route('login')->with($this->toast(__('user::auth.flash.google_not_configured'), 'error'));
        }

        return Socialite::driver('google')->redirect();
    }

    public function googleOauthCallBack(Request $request)
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return redirect()->route('login')->with($this->toast(__('user::auth.flash.google_not_configured'), 'error'));
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::notice('Google OAuth callback failed.', ['error' => $e->getMessage()]);

            return redirect()->route('login')->with($this->toast(__('user::auth.flash.google_failed'), 'error'));
        }

        $email = $googleUser->getEmail();
        $user = $email ? User::where('email', $email)->first() : null;

        if (! $user) {
            return redirect()->route('registration')->with($this->toast(__('user::auth.flash.google_no_account'), 'error'));
        }

        if ((int) $user->status === 0) {
            return redirect()->route('login')->with($this->toast(__('user::auth.flash.blacklisted'), 'error'));
        }

        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')->with($this->toast(__('user::auth.flash.welcome_dashboard', ['name' => $user->name])));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::route('login');
    }

    public function loadForgetMyPass()
    {
        $datas = Country::all();

        return view('auth.forgetpass', compact('datas'));
    }

    public function searchUser(Request $request)
    {
        $request->validate([
            'email_or_phone' => ['bail', 'required', 'string', 'max:255'],
        ], [
            'email_or_phone.required' => __('user::auth.flash.phone_required'),
        ]);

        $user = $this->findUserByIdentifier($request->input('email_or_phone'));

        if (! $user) {
            return back()->with($this->toast(__('user::auth.flash.user_not_found'), 'error'));
        }

        $this->beginPasswordReset($user, 'web');

        return redirect()->route('userOtpLoad')->with($this->toast(__('user::auth.flash.user_found')));
    }

    /**
     * Send (or re-send) the reset code to the account chosen in searchUser(). Request input is ignored.
     */
    public function userOtpLoad(Request $request)
    {
        $user = $this->pendingResetAccount('web', User::class);

        if (! $user) {
            return redirect()->route('forgetMyPass')->with($this->toast(__('user::auth.flash.enter_identifier_first'), 'error'));
        }

        $result = $this->deliverResetOtp($user);

        if ($result === 'limit') {
            return redirect()->route('forgetMyPass')->with($this->toast(__('user::auth.flash.too_many_codes'), 'error'));
        }

        if ($result === 'no_channel') {
            return redirect()->route('forgetMyPass')->with($this->toast(__('user::auth.flash.otp_send_error'), 'error'));
        }

        $this->toastNow(__('user::auth.flash.code_sent'));

        return view('auth.userotp', compact('user'));
    }

    public function validateUserOtp(Request $request)
    {
        $user = $this->pendingResetAccount('web', User::class);

        if (! $user) {
            return redirect()->route('forgetMyPass')->with($this->toast(__('user::auth.flash.enter_identifier_first'), 'error'));
        }

        $validator = Validator::make($request->all(), [
            'otp' => 'required|array|size:6',
            'otp.*' => 'required|digits:1',
        ]);

        if ($validator->fails()) {
            $this->toastNow(__('user::auth.flash.wrong_otp'), 'error');

            return view('auth.userotp', compact('user'));
        }

        if (! verifyOtp($user, implode('', $request->input('otp')))) {
            $this->toastNow(__('user::auth.flash.wrong_or_expired_otp'), 'error');

            return view('auth.userotp', compact('user'));
        }

        $this->grantPasswordReset($user, 'web');
        $this->toastNow(__('user::auth.flash.otp_matched'));

        return view('auth.passconfirm', compact('user'));
    }

    /**
     * Set a new password for the account whose OTP was verified in this session. Any "uuid" input is ignored.
     */
    public function updateUserPassword(Request $request)
    {
        $user = $this->passwordResetAccount('web', User::class);

        if (! $user) {
            return redirect()->route('forgetMyPass')->with($this->toast(__('user::auth.flash.reset_expired'), 'error'));
        }

        $validator = Validator::make($request->all(), [
            'password' => 'required|string|min:8',
            'password_confirmation' => 'required|same:password',
        ], [
            'password.required' => __('user::auth.flash.password_required'),
            'password_confirmation.required' => __('user::auth.flash.confirm_required'),
            'password_confirmation.same' => __('user::auth.flash.confirm_same'),
        ]);

        if ($validator->fails()) {
            $this->toastNow($validator->errors()->first(), 'error');

            return view('auth.passconfirm', compact('user'));
        }

        $user->password = $request->input('password');
        $user->save();

        $this->finishPasswordReset();

        return redirect()->route('login')->with($this->toast(__('user::auth.flash.password_updated')));
    }

    protected function findUserByIdentifier(string $identifier): ?User
    {
        return app(CustomerService::class)->findByIdentifier($identifier);
    }

    protected function countryIso($countryId = null): string
    {
        $iso = Country::query()->whereKey($countryId ?: 18)->value('iso');

        return $iso ? strtoupper($iso) : 'BD';
    }
}
