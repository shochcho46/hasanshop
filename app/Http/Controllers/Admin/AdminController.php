<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesOtpPasswordReset;
use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Country;
use App\Models\Gender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Modules\Admin\Services\DashboardService;

class AdminController extends Controller
{
    use HandlesOtpPasswordReset;

    public function __construct()
    {
        $this->middleware('throttle:login')->only(['adminValidateLogin']);
        $this->middleware('throttle:otp')->only(['findUser', 'otpLoad', 'validateOtp', 'updatePassword']);
    }

    public function adminLogin()
    {
        $datas = Country::all();
        $genders = Gender::all();

        return view('auth.admin.login', compact('datas', 'genders'));
    }

    public function loadForgetMyPass()
    {
        $datas = Country::all();

        return view('auth.admin.forget', compact('datas'));
    }

    public function findUser(Request $request)
    {
        $request->validate([
            'email_or_phone' => ['bail', 'required', 'string', 'max:255'],
        ], [
            'email_or_phone.required' => __('user::auth.flash.phone_required'),
        ]);

        $admin = $this->findAdminByIdentifier($request->input('email_or_phone'));

        if (! $admin) {
            return back()->with($this->toast(__('user::auth.flash.user_not_found'), 'error'));
        }

        $this->beginPasswordReset($admin, 'admin');

        return redirect()->route('otpLoad')->with($this->toast(__('user::auth.flash.user_found')));
    }

    public function adminValidateLogin(Request $request)
    {
        $request->validate([
            'email_or_phone' => ['bail', 'required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email_or_phone.required' => __('user::auth.flash.phone_required'),
        ]);

        $identifier = trim($request->input('email_or_phone'));

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $credential = ['email' => $identifier];
        } else {
            $credential = ['phone' => validationMobileNumber($identifier, $this->countryIso()) ?? $identifier];
        }

        $credential['password'] = $request->input('password');

        if (! Auth::guard('admin')->attempt($credential, $request->boolean('remember'))) {
            return back()->with($this->toast(__('admin::auth.wrong_credentials'), 'error'));
        }

        $admin = Auth::guard('admin')->user();

        if ((int) $admin->status === 0) {
            Auth::guard('admin')->logout();

            return back()->with($this->toast(__('user::auth.flash.blacklisted'), 'error'));
        }

        $request->session()->regenerate();

        return redirect()->to($this->homeFor($admin));
    }

    /**
     * Where an admin lands after signing in: the dashboard, or else the first section their role may
     * open (an "orders only" role would otherwise meet a 403 right after login).
     */
    private function homeFor(Admin $admin): string
    {
        $sections = [
            'dashboard.view' => 'admin.dashboard',
            'orders.view' => 'admin.orders.index',
            'products.view' => 'admin.products.index',
            'categories.view' => 'admin.categories.index',
            'inventory.view' => 'admin.inventory.index',
            'customers.view' => 'admin.customers.index',
            'courier.view' => 'admin.courier.index',
            'payments.view' => 'admin.payments.index',
            'expenses.view' => 'admin.expenses.index',
            'reports.view' => 'admin.reports.index',
            'settings.view' => 'admin.settings.index',
        ];

        foreach ($sections as $permission => $route) {
            if (Route::has($route) && $admin->can($permission)) {
                return route($route);
            }
        }

        return route('admin.dashboard');
    }

    /**
     * Admin dashboard (permission dashboard.view). All figures are prepared by
     * Modules\Admin\Services\DashboardService (ReportService + OrderService); the view runs no queries.
     */
    public function dashboard(Request $request, DashboardService $dashboard)
    {
        /** @var Admin $admin */
        $admin = $request->user('admin');

        abort_unless($admin?->can('dashboard.view'), 403, __('admin::auth.dashboard_forbidden'));

        return view('admin.dashboard', $dashboard->build($admin, is_string($request->query('period')) ? $request->query('period') : null));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('adminLogin');
    }

    /**
     * Send (or re-send) the reset code to the admin chosen in findUser(). Request input is ignored.
     */
    public function otpLoad(Request $request)
    {
        $admin = $this->pendingResetAccount('admin', Admin::class);

        if (! $admin) {
            return redirect()->route('loadForgetMyPass')->with($this->toast(__('user::auth.flash.enter_identifier_first'), 'error'));
        }

        $result = $this->deliverResetOtp($admin);

        if ($result === 'limit') {
            return redirect()->route('loadForgetMyPass')->with($this->toast(__('user::auth.flash.too_many_codes'), 'error'));
        }

        if ($result === 'no_channel') {
            return redirect()->route('loadForgetMyPass')->with($this->toast(__('user::auth.flash.otp_send_error'), 'error'));
        }

        $this->toastNow(__('user::auth.flash.code_sent'));

        return view('auth.admin.otp', compact('admin'));
    }

    public function validateOtp(Request $request)
    {
        $admin = $this->pendingResetAccount('admin', Admin::class);

        if (! $admin) {
            return redirect()->route('loadForgetMyPass')->with($this->toast(__('user::auth.flash.enter_identifier_first'), 'error'));
        }

        $validator = Validator::make($request->all(), [
            'otp' => 'required|array|size:6',
            'otp.*' => 'required|digits:1',
        ]);

        if ($validator->fails() || ! verifyOtp($admin, implode('', $request->input('otp', [])))) {
            $this->toastNow(__('user::auth.flash.wrong_or_expired_otp'), 'error');

            return view('auth.admin.otp', compact('admin'));
        }

        $this->grantPasswordReset($admin, 'admin');

        return view('auth.admin.confirmpass', compact('admin'));
    }

    /**
     * Set a new password for the admin whose OTP was verified in this session. Any "uuid" input is ignored.
     */
    public function updatePassword(Request $request)
    {
        $admin = $this->passwordResetAccount('admin', Admin::class);

        if (! $admin) {
            return redirect()->route('loadForgetMyPass')->with($this->toast(__('user::auth.flash.reset_expired'), 'error'));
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

            return view('auth.admin.confirmpass', compact('admin'));
        }

        $admin->password = $request->input('password');
        $admin->save();

        $this->finishPasswordReset();

        return redirect()->route('adminLogin')->with($this->toast(__('user::auth.flash.password_updated')));
    }

    protected function findAdminByIdentifier(string $identifier): ?Admin
    {
        $identifier = trim($identifier);

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return Admin::where('email', $identifier)->first();
        }

        $phoneNumber = validationMobileNumber($identifier, $this->countryIso());

        return $phoneNumber ? Admin::where('phone', $phoneNumber)->first() : null;
    }

    protected function countryIso(): string
    {
        $iso = Country::query()->whereKey(18)->value('iso');

        return $iso ? strtoupper($iso) : 'BD';
    }
}
