<?php

namespace Modules\User\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\User\Models\CustomerAddress;
use Modules\User\Support\PhoneNormalizer;

/**
 * All writes to customer_addresses. Invariant: a user with at least one address has exactly one default.
 */
class AddressService
{
    /** @return Collection<int, CustomerAddress> */
    public function listFor(User $user): Collection
    {
        return CustomerAddress::query()
            ->ownedBy($user)
            ->orderByDesc('is_default')
            ->latest('id')
            ->get();
    }

    public function defaultFor(User $user): ?CustomerAddress
    {
        return CustomerAddress::query()->ownedBy($user)->where('is_default', true)->first();
    }

    /**
     * @param  array{label?:string, recipient_name:string, phone:string, address_line:string, area?:?string, city?:?string, zone?:?string, is_default?:bool}  $data
     */
    public function create(User $user, array $data): CustomerAddress
    {
        return DB::transaction(function () use ($user, $data) {
            $this->lockUserAddresses($user);

            $address = new CustomerAddress($this->attributes($data));
            $address->user_id = $user->getKey();

            $isFirst = ! CustomerAddress::query()->ownedBy($user)->exists();
            $address->is_default = false;
            $address->save();

            if ($isFirst || ! empty($data['is_default'])) {
                $this->makeDefault($user, $address);
            }

            return $address->refresh();
        });
    }

    public function update(User $user, CustomerAddress $address, array $data): CustomerAddress
    {
        $this->ensureOwnership($user, $address);

        return DB::transaction(function () use ($user, $address, $data) {
            $this->lockUserAddresses($user);

            $address->fill($this->attributes($data))->save();

            if (! empty($data['is_default'])) {
                $this->makeDefault($user, $address);
            }

            return $address->refresh();
        });
    }

    public function delete(User $user, CustomerAddress $address): void
    {
        $this->ensureOwnership($user, $address);

        DB::transaction(function () use ($user, $address) {
            $this->lockUserAddresses($user);

            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $next = CustomerAddress::query()->ownedBy($user)->latest('id')->first();

                if ($next) {
                    $this->makeDefault($user, $next);
                }
            }
        });
    }

    public function setDefault(User $user, CustomerAddress $address): CustomerAddress
    {
        $this->ensureOwnership($user, $address);

        return DB::transaction(function () use ($user, $address) {
            $this->lockUserAddresses($user);
            $this->makeDefault($user, $address);

            return $address->refresh();
        });
    }

    /**
     * Guard used by every write (and by the policy): the address must belong to the user.
     *
     * @throws AuthorizationException
     */
    public function ensureOwnership(User $user, CustomerAddress $address): void
    {
        if ((int) $address->user_id !== (int) $user->getKey()) {
            throw new AuthorizationException(__('user::account.flash.address_not_yours'));
        }
    }

    public function owns(User $user, CustomerAddress $address): bool
    {
        return (int) $address->user_id === (int) $user->getKey();
    }

    private function makeDefault(User $user, CustomerAddress $address): void
    {
        CustomerAddress::query()
            ->ownedBy($user)
            ->whereKeyNot($address->getKey())
            ->where('is_default', true)
            ->update(['is_default' => false]);

        $address->forceFill(['is_default' => true])->save();
    }

    /** Serialise concurrent address writes of one user (no-op on SQLite, row locks on MySQL). */
    private function lockUserAddresses(User $user): void
    {
        CustomerAddress::query()->ownedBy($user)->lockForUpdate()->pluck('id');
    }

    private function attributes(array $data): array
    {
        $attributes = array_intersect_key($data, array_flip([
            'label', 'recipient_name', 'phone', 'address_line', 'area', 'city', 'zone',
        ]));

        if (array_key_exists('phone', $attributes)) {
            $attributes['phone'] = PhoneNormalizer::normalize($attributes['phone']) ?? $attributes['phone'];
        }

        foreach (['area', 'city', 'zone'] as $optional) {
            if (array_key_exists($optional, $attributes) && $attributes[$optional] === '') {
                $attributes[$optional] = null;
            }
        }

        return $attributes;
    }
}
