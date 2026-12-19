<?php

namespace Modules\User\Tests\Feature;

use App\Jobs\SendSmsJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\User\Contracts\ClaimableOrders;
use Modules\User\Tests\Support\FakeClaimableOrders;
use Tests\TestCase;

class PhoneVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function lastCode(string $phone): string
    {
        $job = collect(Queue::pushed(SendSmsJob::class))->last(fn (SendSmsJob $job) => $job->mobile === $phone);
        $this->assertNotNull($job, "an SMS was queued to {$phone}");
        preg_match('/(\d{6})/', $job->message, $m);

        return $m[1];
    }

    public function test_customer_verifies_own_phone_and_guest_orders_are_linked(): void
    {
        Queue::fake();
        $orders = new FakeClaimableOrders;
        $orders->addGuestOrder('01712345678');
        $this->app->instance(ClaimableOrders::class, $orders);

        $user = User::factory()->create(['phone' => '01712345678', 'phone_verified_at' => null]);

        // Registration-time state: nothing is linked before verification.
        $this->actingAs($user)->get(route('account.dashboard'))->assertOk();
        $this->assertSame(0, $orders->attachCalls);

        $this->actingAs($user)->post(route('account.phone.send'))->assertRedirect(route('account.phone.show'));
        $code = $this->lastCode('01712345678');

        $this->actingAs($user)->post(route('account.phone.verify'), ['code' => $code === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->phone_verified_at);
        $this->assertSame(0, $orders->attachCalls);

        $this->actingAs($user)->post(route('account.phone.verify'), ['code' => $code])
            ->assertRedirect(route('account.dashboard'));

        $this->assertNotNull($user->fresh()->phone_verified_at);
        $this->assertSame($user->id, $orders->orders[0]['customer_id']);
    }

    public function test_changing_phone_requires_a_code_sent_to_the_new_number(): void
    {
        Queue::fake();
        $user = User::factory()->create(['phone' => '01712345678', 'phone_verified_at' => now()]);

        $this->actingAs($user)->post(route('account.phone.send'), ['new_phone' => '+8801812345678'])->assertRedirect();
        $this->assertSame('01712345678', $user->fresh()->phone, 'phone unchanged until the code is confirmed');

        $code = $this->lastCode('01812345678');
        $this->actingAs($user)->post(route('account.phone.verify'), ['code' => $code])->assertRedirect(route('account.dashboard'));

        $this->assertSame('01812345678', $user->fresh()->phone);
        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_cannot_take_another_customers_number(): void
    {
        Queue::fake();
        User::factory()->create(['phone' => '01812345678']);
        $user = User::factory()->create(['phone' => '01712345678']);

        $this->actingAs($user)->post(route('account.phone.send'), ['new_phone' => '01812345678'])->assertSessionHasErrors('new_phone');
        Queue::assertNothingPushed();
    }

    public function test_verify_without_requesting_a_code_fails(): void
    {
        $user = User::factory()->create(['phone_verified_at' => null]);

        $this->actingAs($user)->post(route('account.phone.verify'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    public function test_claim_endpoint_refuses_unverified_phone(): void
    {
        $orders = new FakeClaimableOrders;
        $orders->addGuestOrder('01712345678');
        $this->app->instance(ClaimableOrders::class, $orders);
        $user = User::factory()->create(['phone' => '01712345678', 'phone_verified_at' => null]);

        $this->actingAs($user)->post(route('account.orders.claim'))->assertRedirect(route('account.phone.show'));
        $this->assertSame(0, $orders->attachCalls);
    }
}
