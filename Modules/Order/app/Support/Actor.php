<?php

namespace Modules\Order\Support;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Who caused an order change. Stored on order_status_histories as changed_by_type / changed_by_id.
 *
 * Types: admin, customer, guest, system, courier, payment.
 */
final class Actor
{
    public const ADMIN = 'admin';

    public const CUSTOMER = 'customer';

    public const GUEST = 'guest';

    public const SYSTEM = 'system';

    public const COURIER = 'courier';

    public const PAYMENT = 'payment';

    private function __construct(
        public readonly string $type,
        public readonly ?int $id = null,
        public readonly ?Authenticatable $model = null,
    ) {}

    public static function admin(Admin $admin): self
    {
        return new self(self::ADMIN, (int) $admin->getKey(), $admin);
    }

    public static function customer(User $user): self
    {
        return new self(self::CUSTOMER, (int) $user->getKey(), $user);
    }

    public static function guest(): self
    {
        return new self(self::GUEST);
    }

    public static function system(): self
    {
        return new self(self::SYSTEM);
    }

    public static function courier(): self
    {
        return new self(self::COURIER);
    }

    public static function payment(): self
    {
        return new self(self::PAYMENT);
    }

    /** Admin → admin, User → customer, null → guest. */
    public static function from(?Authenticatable $user): self
    {
        return match (true) {
            $user instanceof Admin => self::admin($user),
            $user instanceof User => self::customer($user),
            default => self::guest(),
        };
    }

    /** The authenticated model to record on inventory movements (null for guest/system actors). */
    public function inventoryActor(): ?Authenticatable
    {
        return $this->model instanceof Model ? $this->model : null;
    }

    /** @return array{changed_by_type: string, changed_by_id: int|null} */
    public function toHistory(): array
    {
        return ['changed_by_type' => $this->type, 'changed_by_id' => $this->id];
    }
}
