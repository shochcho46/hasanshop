<?php

namespace Modules\User\Http\Controllers\Api\V1;

use App\ApiResponseTrait;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\User\Http\Requests\Api\ApiAddressRequest;
use Modules\User\Models\CustomerAddress;
use Modules\User\Services\AddressService;
use Modules\User\Transformers\AddressResource;

/**
 * The authenticated customer's saved addresses (auth:api). Addresses are looked up within the
 * customer's own rows, so another customer's address id is a 404 (its existence is not revealed).
 */
class AddressController extends Controller
{
    use ApiResponseTrait;

    public function __construct(private readonly AddressService $addresses) {}

    public function index(Request $request): JsonResponse
    {
        return $this->successResponse(
            AddressResource::collection($this->addresses->listFor($this->customer($request))),
            __('user::api.addresses_loaded'),
        );
    }

    public function store(ApiAddressRequest $request): JsonResponse
    {
        $address = $this->addresses->create($this->customer($request), $request->validated());

        return $this->successResponse(new AddressResource($address), __('user::api.address_saved'), 201);
    }

    public function update(ApiAddressRequest $request, string $address): JsonResponse
    {
        $user = $this->customer($request);
        $updated = $this->addresses->update($user, $this->find($user, $address), $request->validated());

        return $this->successResponse(new AddressResource($updated), __('user::api.address_updated'));
    }

    public function destroy(Request $request, string $address): JsonResponse
    {
        $user = $this->customer($request);
        $this->addresses->delete($user, $this->find($user, $address));

        return $this->successResponse(null, __('user::api.address_deleted'));
    }

    private function customer(Request $request): User
    {
        /** @var User $user */
        $user = $request->user('api');

        return $user;
    }

    private function find(User $user, string $id): CustomerAddress
    {
        $address = CustomerAddress::query()->ownedBy($user)->whereKey((int) $id)->firstOrFail();
        $this->authorizeForUser($user, 'update', $address);

        return $address;
    }
}
