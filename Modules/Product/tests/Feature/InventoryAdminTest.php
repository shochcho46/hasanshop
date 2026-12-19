<?php

namespace Modules\Product\Tests\Feature;

use App\Models\Admin;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Models\InventoryMovement;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;
use Tests\TestCase;

class InventoryAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
    }

    private function admin(array $permissions = ['inventory.view', 'inventory.adjust']): Admin
    {
        $admin = Admin::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    public function test_adjust_through_the_admin_writes_a_movement(): void
    {
        $admin = $this->admin();
        $product = Product::factory()->stock(4)->create();

        $this->actingAs($admin, 'admin')
            ->from(route('admin.inventory.index'))
            ->post(route('admin.inventory.adjust', $product), ['quantity' => 6, 'reason' => 'Supplier delivery'])
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHas('alert-type', 'success');

        $this->assertSame(10, $product->fresh()->stock_quantity);
        $movement = InventoryMovement::sole();
        $this->assertSame(InventoryMovementType::Adjustment, $movement->type);
        $this->assertSame('Supplier delivery', $movement->note);
        $this->assertTrue($movement->createdBy->is($admin));
    }

    public function test_admin_adjust_cannot_take_stock_negative(): void
    {
        $product = Product::factory()->stock(2)->create();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.inventory.adjust', $product), ['quantity' => -5, 'reason' => 'Damaged'])
            ->assertSessionHasErrors('quantity');

        $this->assertSame(2, $product->fresh()->stock_quantity);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_adjust_requires_reason_and_nonzero_quantity(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.inventory.adjust', $product), ['quantity' => 0])
            ->assertSessionHasErrors(['quantity', 'reason']);
    }

    public function test_view_only_admin_cannot_adjust(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin(['inventory.view']), 'admin')
            ->post(route('admin.inventory.adjust', $product), ['quantity' => 1, 'reason' => 'x'])
            ->assertForbidden();
    }

    public function test_inventory_pages_render_and_filter_low_stock(): void
    {
        $admin = $this->admin();
        $low = Product::factory()->stock(1)->create(['name' => 'Nearly Gone']);
        Product::factory()->stock(500)->create(['name' => 'Plenty Here']);
        app(InventoryService::class)->adjust($low, 1, 'adjustment', null, 'Found one more');

        $this->actingAs($admin, 'admin')->get(route('admin.inventory.index', ['stock' => 'low_stock']))
            ->assertOk()->assertSee('Nearly Gone')->assertDontSee('Plenty Here');

        $this->actingAs($admin, 'admin')->get(route('admin.inventory.movements', $low))
            ->assertOk()->assertSee('Found one more')->assertSee('Manual adjustment');
    }
}
