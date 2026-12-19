<?php

namespace Modules\User\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\User\Http\Requests\Api\ApiLoginRequest;
use Modules\User\Http\Requests\Api\ApiRegisterRequest;
use Modules\User\Services\CustomerService;
use Modules\User\Transformers\UserResource;

/**
 * Customer API authentication (Passport personal access tokens, guard "api").
 *
 * The legacy routes api/v1/user/login, api/v1/user/auth/logout and api/v1/user/full/detail are aliases
 * of login(), logout() and me() (deprecated, see docs/api/v1.md).
 */
class AuthController extends Controller
{
    use ApiResponseTrait;

    public const TOKEN_NAME = 'mobile';

    public function __construct(private readonly CustomerService $customers) {}

    /** POST api/v1/auth/register */
    public function register(Request $request): JsonResponse
    {
        if (! CustomerService::registrationEnabled()) {
            return $this->errorResponse(__('user::api.registration_closed'), 403);
        }

        // Resolved after the setting check so a closed registration never reports validation errors.
        $data = app(ApiRegisterRequest::class)->validated();

        $user = $this->customers->register($data);

        return $this->successResponse($this->tokenPayload($request, $user), __('user::api.registered'), 201);
    }

    /** POST api/v1/auth/login (also the deprecated POST api/v1/user/login) */
    public function login(ApiLoginRequest $request): JsonResponse
    {
        $user = $this->customers->attempt((string) $request->validated('login_id'), (string) $request->validated('password'));

        // One generic message for an unknown account or a wrong password (no account enumeration).
        if ($user === null) {
            return $this->errorResponse(__('user::api.invalid_credentials'), 422, ['login_id' => [__('user::api.credentials_mismatch')]]);
        }

        if (! $user->isActive()) {
            return $this->errorResponse(__('user::api.inactive'), 403);
        }

        return $this->successResponse($this->tokenPayload($request, $user), __('user::api.logged_in'));
    }

    /** POST api/v1/auth/logout (also the deprecated GET api/v1/user/auth/logout): revokes the current token. */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user('api')?->token();

        if ($token !== null && method_exists($token, 'revoke')) {
            $token->revoke();
        }

        return $this->successResponse(null, __('user::api.logged_out'));
    }

    /** GET api/v1/auth/me (also the deprecated GET api/v1/user/full/detail). Any user_id parameter is ignored. */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user('api');

        return $this->successResponse(new UserResource($user->loadMissing('userDetail')), __('user::api.user_detail'));
    }

    /**
     * @return array{user: array<string, mixed>, token: string, token_type: string}
     */
    private function tokenPayload(Request $request, User $user): array
    {
        return [
            'user' => (new UserResource($user->loadMissing('userDetail')))->resolve($request),
            'token' => $user->createToken(self::TOKEN_NAME)->accessToken,
            'token_type' => 'Bearer',
        ];
    }
}
