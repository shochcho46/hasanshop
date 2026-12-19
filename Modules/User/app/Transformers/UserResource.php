<?php

namespace Modules\User\Transformers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The authenticated customer's own profile. Never includes the password, OTP fields or tokens
 * (they are hidden on the model and not listed here).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profilePic = $this->getFirstMedia('user_profile')?->getUrl();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => (int) $this->status,
            'phone_verified' => $this->phone_verified_at !== null,
            'phone_verified_at' => $this->phone_verified_at?->toIso8601String(),
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'user_detail' => $this->whenLoaded('userDetail', fn () => $this->userDetail ? new UserDetailResource($this->userDetail) : null),
            'profilePic' => $profilePic !== null ? url($profilePic) : null,
        ];
    }
}
