<?php

namespace Modules\User\Tests\Unit;

use App\Models\User;
use Modules\User\Contracts\ClaimableOrders;
use Modules\User\Exceptions\PhoneNotVerified;
use Modules\User\Services\GuestOrderClaimService;
use Modules\User\Support\NullClaimableOrders;
use Modules\User\Tests\Support\FakeClaimableOrders;
use Tests\TestCase;

class GuestOrderClaimServiceTest extends TestCase
{
    private function user(array $attributes): User
    {
        $user = User::factory()->make($attributes);
        $user->id = 42;

        return $user;
    }

    public function test_unverified_phone_cannot_claim_and_sees_nothing(): void
    {
        $orders = new FakeClaimableOrders;
        $orders->addGuestOrder('01712345678');
        $service = new GuestOrderClaimService($orders);
        $user = $this->user(['phone' => '01712345678', 'phone_verified_at' => null]);

        $this->assertFalse($service->canClaim($user));
        $this->assertSame(0, $service->claimableCount($user), 'knowing a number never reveals orders');

        try {
            $service->claimGuestOrders($user);
            $this->fail('Expected PhoneNotVerified');
        } catch (PhoneNotVerified) {
            // expected
        }

        $this->assertSame(0, $orders->attachCalls);
        $this->assertNull($orders->orders[0]['customer_id']);
    }

    public function test_verified_phone_claims_only_matching_guest_orders(): void
    {
        $orders = new FakeClaimableOrders;
        $orders->addGuestOrder('01712345678');
        $orders->addGuestOrder('01712345678');
        $orders->addGuestOrder('01899999999');
        $service = new GuestOrderClaimService($orders);
        $user = $this->user(['phone' => '+8801712345678', 'phone_verified_at' => now()]);

        $this->assertSame(2, $service->claimableCount($user));
        $this->assertSame(2, $service->claimGuestOrders($user));
        $this->assertSame([42, 42, null], array_column($orders->orders, 'customer_id'));

        // Idempotent: nothing left to claim.
        $this->assertSame(0, $service->claimGuestOrders($user));
    }

    public function test_null_implementation_is_bound_until_the_order_module_exists(): void
    {
        if (User::hasOrdersModule()) {
            $this->markTestSkipped('Order module installed; it binds its own ClaimableOrders.');
        }

        $this->assertInstanceOf(NullClaimableOrders::class, app(ClaimableOrders::class));
        $this->assertSame(0, app(GuestOrderClaimService::class)->claimGuestOrders($this->user(['phone' => '01712345678', 'phone_verified_at' => now()])));
    }
}
