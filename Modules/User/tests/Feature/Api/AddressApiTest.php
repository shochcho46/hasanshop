<?php

namespace Modules\User\Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Modules\User\Models\CustomerAddress;
use Tests\TestCase;

class AddressApiTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'label' => 'Home',
            'recipient_name' => 'Rahim Uddin',
            'phone' => '+8801712345678',
            'address_line' => 'House 1, Road 2',
            'area' => 'Dhanmondi',
            'city' => 'Dhaka',
            'zone' => 'inside_dhaka',
        ];
    }

    public function test_customer_manages_their_addresses(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, [], 'api');

        $first = $this->postJson('/api/v1/addresses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.phone', '01712345678')
            ->assertJsonPath('data.is_default', true)
            ->assertJsonPath('data.zone_label', 'Inside Dhaka')
            ->json('data');

        $second = $this->postJson('/api/v1/addresses', $this->payload(['label' => 'Office', 'is_default' => true]))
            ->assertCreated()
            ->assertJsonPath('data.is_default', true)
            ->json('data');

        $this->getJson('/api/v1/addresses')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second['id']);

        $this->putJson("/api/v1/addresses/{$first['id']}", $this->payload(['address_line' => 'House 9, Road 9']))
            ->assertOk()
            ->assertJsonPath('data.address_line', 'House 9, Road 9');

        $this->putJson("/api/v1/addresses/{$first['id']}", $this->payload(['label' => 'Castle', 'phone' => '123']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['label', 'phone']);

        $this->deleteJson("/api/v1/addresses/{$second['id']}")->assertOk();
        $this->assertDatabaseMissing('customer_addresses', ['id' => $second['id']]);
        $this->assertTrue((bool) CustomerAddress::findOrFail($first['id'])->is_default);
    }

    public function test_another_customers_address_is_404(): void
    {
        $owner = User::factory()->create();
        $address = CustomerAddress::factory()->create(['user_id' => $owner->id]);

        Passport::actingAs(User::factory()->create(), [], 'api');

        $this->putJson("/api/v1/addresses/{$address->id}", $this->payload())->assertNotFound();
        $this->deleteJson("/api/v1/addresses/{$address->id}")->assertNotFound();
        $this->getJson('/api/v1/addresses')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('customer_addresses', ['id' => $address->id, 'address_line' => $address->address_line]);
    }
}
