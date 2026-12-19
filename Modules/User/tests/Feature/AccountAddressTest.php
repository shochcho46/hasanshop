<?php

namespace Modules\User\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\User\Models\CustomerAddress;
use Tests\TestCase;

class AccountAddressTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'recipient_name' => 'Rahim Uddin',
            'phone' => '+8801712345678',
            'address_line' => 'House 12, Road 5, Dhanmondi',
            'area' => 'Dhanmondi',
            'city' => 'Dhaka',
            'zone' => 'inside_dhaka',
        ], $overrides);
    }

    public function test_customer_can_create_an_address_and_the_first_one_becomes_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload())
            ->assertRedirect(route('account.addresses.index'));

        $address = $user->addresses()->first();
        $this->assertNotNull($address);
        $this->assertTrue($address->is_default);
        $this->assertSame('01712345678', $address->phone, 'phone is normalised');

        $this->actingAs($user)->get(route('account.addresses.index'))->assertOk()->assertSee('House 12, Road 5, Dhanmondi');
    }

    public function test_only_one_default_address_per_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload());
        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload(['label' => 'Office', 'is_default' => '1']));

        $this->assertSame(1, CustomerAddress::where('user_id', $user->id)->where('is_default', true)->count());
        $this->assertSame('Office', $user->addresses()->where('is_default', true)->value('label'));

        $home = $user->addresses()->where('label', 'Home')->first();
        $this->actingAs($user)->post(route('account.addresses.default', $home))->assertRedirect();

        $this->assertTrue($home->fresh()->is_default);
        $this->assertSame(1, CustomerAddress::where('user_id', $user->id)->where('is_default', true)->count());
    }

    public function test_customer_can_update_and_delete_an_address_and_default_moves(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload());
        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload(['label' => 'Office']));

        $default = $user->addresses()->where('is_default', true)->first();
        $other = $user->addresses()->where('is_default', false)->first();

        $this->actingAs($user)->get(route('account.addresses.edit', $default))->assertOk();
        $this->actingAs($user)->put(route('account.addresses.update', $default), $this->payload(['address_line' => 'Flat 3B, Gulshan 2', 'zone' => '']))
            ->assertRedirect(route('account.addresses.index'));

        $this->assertSame('Flat 3B, Gulshan 2', $default->fresh()->address_line);
        $this->assertNull($default->fresh()->zone);

        $this->actingAs($user)->delete(route('account.addresses.destroy', $default))->assertRedirect(route('account.addresses.index'));

        $this->assertModelMissing($default);
        $this->assertTrue($other->fresh()->is_default, 'the remaining address becomes the default');
    }

    public function test_validation_errors(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->payload([
            'phone' => '123',
            'address_line' => '',
            'zone' => 'mars',
            'label' => 'Castle',
        ]))->assertSessionHasErrors(['phone', 'address_line', 'zone', 'label']);

        $this->assertSame(0, CustomerAddress::count());
    }

    public function test_user_cannot_view_edit_or_delete_another_users_address(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $address = CustomerAddress::factory()->for($owner)->default()->create(['address_line' => 'Owner secret street']);

        $this->actingAs($intruder)->get(route('account.addresses.edit', $address))->assertForbidden();
        $this->actingAs($intruder)->put(route('account.addresses.update', $address), $this->payload())->assertForbidden();
        $this->actingAs($intruder)->post(route('account.addresses.default', $address))->assertForbidden();
        $this->actingAs($intruder)->delete(route('account.addresses.destroy', $address))->assertForbidden();
        $this->actingAs($intruder)->get(route('account.addresses.index'))->assertOk()->assertDontSee('Owner secret street');

        $this->assertModelExists($address);
        $this->assertSame('Owner secret street', $address->fresh()->address_line);
    }

    public function test_unknown_address_is_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('account.addresses.edit', 999))->assertNotFound();
    }
}
