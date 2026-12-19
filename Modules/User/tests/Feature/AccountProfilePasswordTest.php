<?php

namespace Modules\User\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_change_requires_the_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secret1']);

        $this->actingAs($user)->from(route('account.password.edit'))->put(route('account.password.update'), [
            'current_password' => 'wrong-one',
            'password' => 'new-secret1',
            'password_confirmation' => 'new-secret1',
        ])->assertRedirect(route('account.password.edit'))->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('old-secret1', $user->fresh()->password));
    }

    public function test_password_change_with_current_password(): void
    {
        $user = User::factory()->create(['password' => 'old-secret1']);

        $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'old-secret1',
            'password' => 'new-secret1',
            'password_confirmation' => 'new-secret1',
        ])->assertRedirect(route('account.password.edit'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('new-secret1', $user->fresh()->password));
    }

    public function test_password_change_requires_confirmation(): void
    {
        $user = User::factory()->create(['password' => 'old-secret1']);

        $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'old-secret1',
            'password' => 'new-secret1',
            'password_confirmation' => 'different1',
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('old-secret1', $user->fresh()->password));
    }

    public function test_profile_updates_name_and_email_but_not_phone(): void
    {
        $user = User::factory()->create(['phone' => '01712345678', 'email' => 'old@example.test']);

        $this->actingAs($user)->put(route('account.profile.update'), [
            'name' => 'New Name',
            'email' => 'NEW@example.test',
            'phone' => '01899999999',
        ])->assertRedirect(route('account.profile.edit'));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.test', $user->email);
        $this->assertNull($user->email_verified_at, 'a changed email is no longer verified');
        $this->assertSame('01712345678', $user->phone, 'phone is read-only on the profile form');
    }

    public function test_profile_email_must_be_unique_and_can_be_cleared(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);
        $user = User::factory()->create(['email' => 'mine@example.test']);

        $this->actingAs($user)->put(route('account.profile.update'), ['name' => 'Me', 'email' => 'taken@example.test'])
            ->assertSessionHasErrors('email');

        $this->actingAs($user)->put(route('account.profile.update'), ['name' => 'Me', 'email' => ''])
            ->assertSessionHasNoErrors();

        $this->assertNull($user->fresh()->email);
    }
}
