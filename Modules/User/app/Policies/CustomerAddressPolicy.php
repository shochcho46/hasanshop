<?php

namespace Modules\User\Policies;

use App\Models\User;
use Modules\User\Models\CustomerAddress;

/** Customers may only see and change their own addresses. */
class CustomerAddressPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, CustomerAddress $address): bool
    {
        return $this->owns($user, $address);
    }

    public function update(User $user, CustomerAddress $address): bool
    {
        return $this->owns($user, $address);
    }

    public function delete(User $user, CustomerAddress $address): bool
    {
        return $this->owns($user, $address);
    }

    private function owns(User $user, CustomerAddress $address): bool
    {
        return (int) $address->user_id === (int) $user->getKey();
    }
}
