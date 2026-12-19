<?php

namespace Modules\User\Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_renders(): void
    {
        $this->get(route('registration'))->assertOk()->assertSee('name="phone"', false)->assertDontSee('gender_id');
    }

    public function test_customer_can_register_with_mobile_and_password_only(): void
    {
        $response = $this->post(route('storRegistration'), [
            'name' => 'Rahim Uddin',
            'phone' => '+880 1712-345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('account.dashboard'));

        $user = User::where('phone', '01712345678')->first();
        $this->assertNotNull($user, 'phone is stored normalised as 01XXXXXXXXX');
        $this->assertNull($user->email);
        $this->assertNull($user->phone_verified_at, 'registration never verifies the phone');
        $this->assertTrue($user->isActive());
        $this->assertAuthenticatedAs($user, 'web');

        $this->get(route('account.dashboard'))->assertOk()->assertSee('Rahim Uddin');
    }

    public function test_registration_accepts_an_optional_email(): void
    {
        $this->post(route('storRegistration'), [
            'name' => 'Karim',
            'phone' => '01812345678',
            'email' => 'Karim@Example.test',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertDatabaseHas('users', ['phone' => '01812345678', 'email' => 'karim@example.test']);
    }

    public function test_duplicate_mobile_is_rejected_in_any_format(): void
    {
        User::factory()->create(['phone' => '01712345678']);

        $this->from(route('registration'))->post(route('storRegistration'), [
            'name' => 'Someone',
            'phone' => '8801712345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('registration'))->assertSessionHasErrors('phone');

        $this->assertSame(1, User::count());
        $this->assertGuest('web');
    }

    public function test_invalid_mobile_and_short_password_are_rejected(): void
    {
        $this->post(route('storRegistration'), [
            'name' => 'X Y',
            'phone' => '12345',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['phone', 'password']);

        $this->assertSame(0, User::count());
    }

    public function test_registration_can_be_disabled_by_setting(): void
    {
        if (! function_exists('setting') || ! class_exists(SettingService::class)) {
            $this->markTestSkipped('Setting module not installed.');
        }

        app(SettingService::class)->set('checkout', 'registration_enabled', false);

        $this->get(route('registration'))->assertRedirect(route('login'));

        $this->post(route('storRegistration'), [
            'name' => 'Blocked',
            'phone' => '01912345678',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect(route('login'));

        $this->assertSame(0, User::count());
        $this->get(route('login'))->assertOk()->assertDontSee(route('registration'));
    }

    public function test_customer_can_log_in_with_mobile_in_any_format(): void
    {
        $user = User::factory()->create(['phone' => '01712345678', 'password' => 'secret123']);
        Event::fake([Login::class]);

        $this->post(route('loginCheck'), ['email_or_phone' => '+8801712345678', 'password' => 'secret123'])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
        Event::assertDispatched(Login::class);
    }

    public function test_customer_can_log_in_with_email(): void
    {
        $user = User::factory()->create(['email' => 'buyer@example.test', 'password' => 'secret123']);

        $this->post(route('loginCheck'), ['email_or_phone' => 'buyer@example.test', 'password' => 'secret123'])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_wrong_password_and_unknown_account_get_the_same_error(): void
    {
        User::factory()->create(['phone' => '01712345678', 'password' => 'secret123']);

        $wrong = $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'nope-nope']);
        $unknown = $this->post(route('loginCheck'), ['email_or_phone' => '01799999999', 'password' => 'nope-nope']);

        $wrong->assertSessionHasErrors(['email_or_phone' => 'These credentials do not match our records.']);
        $unknown->assertSessionHasErrors(['email_or_phone' => 'These credentials do not match our records.']);
        $this->assertGuest('web');
    }

    public function test_inactive_customer_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['phone' => '01712345678', 'password' => 'secret123']);

        $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'secret123'])
            ->assertSessionHasErrors('email_or_phone');

        $this->assertGuest('web');
    }

    public function test_login_is_throttled_at_five_per_minute(): void
    {
        User::factory()->create(['phone' => '01712345678', 'password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'wrong-pass'])->assertStatus(302);
        }

        $this->post(route('loginCheck'), ['email_or_phone' => '01712345678', 'password' => 'secret123'])->assertStatus(429);
        $this->assertGuest('web');
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->withSession(['probe' => 'x'])
            ->post(route('account.logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest('web');
        $this->assertNull(session('probe'));
    }

    public function test_legacy_logout_route_still_works(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->get(route('user.logout'))->assertRedirect(route('login'));
        $this->assertGuest('web');
    }

    public function test_legacy_dashboard_redirects_to_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->get(route('user.dashboard'))->assertRedirect(route('account.dashboard'));
    }

    public function test_account_area_requires_login(): void
    {
        foreach (['account.dashboard', 'account.profile.edit', 'account.addresses.index', 'account.password.edit', 'account.orders.index', 'account.phone.show'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_all_account_pages_render(): void
    {
        $user = User::factory()->create();

        foreach (['account.dashboard', 'account.profile.edit', 'account.addresses.index', 'account.addresses.create', 'account.password.edit', 'account.orders.index', 'account.phone.show'] as $name) {
            $this->actingAs($user, 'web')->get(route($name))->assertOk();
        }
    }

    public function test_orders_page_shows_no_orders_yet_without_the_order_module(): void
    {
        if (User::hasOrdersModule()) {
            $this->markTestSkipped('Order module installed; phase 05 covers the order list.');
        }

        $user = User::factory()->create();

        $this->actingAs($user, 'web')->get(route('account.orders.index'))->assertOk()->assertSee('No orders yet.');
        $this->actingAs($user, 'web')->get(route('account.orders.show', 'ORD-202612-00001'))->assertNotFound();
    }
}
