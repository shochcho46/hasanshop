<?php

namespace Modules\User\Http\Controllers\Api;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Modules\User\Transformers\UserResource;

/**
 * Customer API authentication (Passport, guard "api").
 */
class UserAuthController extends Controller
{
    use ApiResponseTrait;

    public function userLoginValidation(Request $request): JsonResponse
    {
        $request->validate([
            'login_id' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'country_id' => ['nullable', 'string', 'size:2'],
        ]);

        $loginId = trim($request->input('login_id'));

        if (filter_var($loginId, FILTER_VALIDATE_EMAIL)) {
            $user = User::where('email', $loginId)->first();
        } else {
            $phoneNumber = validationMobileNumber($loginId, strtoupper($request->input('country_id') ?: 'BD'));
            $user = $phoneNumber ? User::where('phone', $phoneNumber)->first() : null;
        }

        // One generic message for unknown user / wrong password to avoid account enumeration.
        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return $this->errorResponse(__('user::api.invalid_credentials'), 422, ['login_id' => [__('user::api.credentials_mismatch')]]);
        }

        if ((int) $user->status !== 1) {
            return $this->errorResponse(__('user::api.inactive'), 403);
        }

        $token = $user->createToken('customer-api')->accessToken;

        return $this->successResponse([
            'user' => (new UserResource($user->loadMissing('userDetail')))->resolve($request),
            'token' => $token,
            'token_type' => 'Bearer',
        ], __('user::api.logged_in'));
    }

    public function userLogout(Request $request): JsonResponse
    {
        $request->user('api')?->token()?->revoke();

        return $this->successResponse(null, __('user::api.logged_out'));
    }

    /**
     * The authenticated customer's own profile. (The legacy "user_id" parameter is ignored: it allowed
     * reading any customer's data.)
     */
    public function userDetail(Request $request): JsonResponse
    {
        $user = $request->user('api')->loadMissing('userDetail');

        return $this->successResponse(new UserResource($user), __('user::api.user_detail'));
    }
}
