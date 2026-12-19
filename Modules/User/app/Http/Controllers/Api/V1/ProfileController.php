<?php

namespace Modules\User\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Modules\User\Http\Requests\Api\ApiChangePasswordRequest;
use Modules\User\Http\Requests\Api\ApiUpdateProfileRequest;
use Modules\User\Services\CustomerService;
use Modules\User\Transformers\UserResource;

/** The authenticated customer's profile (auth:api). */
class ProfileController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly CustomerService $customers) {}

    /** PUT api/v1/profile: name and email. */
    public function update(ApiUpdateProfileRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');
        $user = $this->customers->updateProfile($user, $request->validated());

        return $this->successResponse(new UserResource($user->loadMissing('userDetail')), __('user::api.profile_updated'));
    }

    /**
     * PUT api/v1/profile/password. Changing the password revokes every token of the customer (including
     * the one used for this request), so a fresh token is returned.
     */
    public function password(ApiChangePasswordRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');
        $this->customers->changePassword($user, (string) $request->validated('password'));

        return $this->successResponse([
            'token' => $user->createToken(AuthController::TOKEN_NAME)->accessToken,
            'token_type' => 'Bearer',
        ], __('user::api.password_changed'));
    }
}
