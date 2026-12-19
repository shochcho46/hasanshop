<?php

namespace Modules\Product\Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Product\Enums\InventoryMovementType;
use Modules\Product\Enums\StockAvailability;
use Modules\Product\Exceptions\InsufficientStockException;
use Modules\Product\Models\InventoryMovement;
use Modules\Product\Models\Product;
use Modules\Product\Services\InventoryService;
use Modules\Setting\Services\SettingService;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private InventoryService $inventory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->inventory = app(InventoryService::class);
    }

    public function test_adjust_changes_stock_and_writes_a_movement(): void
    {
        $product = Product::factory()->stock(10)->create();
        $admin = Admin::factory()->create();

        $movement = $this->inventory->adjust($product, 5, InventoryMovementType::Adjustment, null, 'New shipment', $admin);

        $this->assertSame(15, $product->stock_quantity);
        $this->assertSame(15, Product::find($product->id)->stock_quantity);
        $this->assertSame(InventoryMovementType::Adjustment, $movement->type);
        $this->assertSame(5, $movement->quantity_change);
        $this->assertSame(15, $movement->stock_after);
        $this->assertSame('New shipment', $movement->note);
        $this->assertTrue($movement->createdBy->is($admin));

        $this->inventory->adjust($product, -3, 'correction');
        $this->assertSame(12, Product::find($product->id)->stock_quantity);
        $this->assertSame(2, InventoryMovement::where('product_id', $product->id)->count());
    }

    public function test_negative_adjust_below_zero_is_rejected(): void
    {
        $product = Product::factory()->stock(2)->create();

        try {
            $this->inventory->adjust($product, -3);
            $this->fail('Expected InsufficientStockException');
        } catch (InsufficientStockException $e) {
            $this->assertSame(2, $e->available);
        }

        $this->assertSame(2, Product::find($product->id)->stock_quantity);
        $this->assertSame(0, InventoryMovement::count());
    }

    public function test_deduct_beyond_stock_throws_and_leaves_stock_unchanged(): void
    {
        $product = Product::factory()->stock(3)->create();
        $order = User::factory()->create(); // any model works as a reference

        $this->expectException(InsufficientStockException::class);

        try {
            DB::transaction(fn () => $this->inventory->deduct($product, 4, $order));
        } finally {
            $this->assertSame(3, Product::find($product->id)->stock_quantity);
            $this->assertSame(0, InventoryMovement::count());
        }
    }

    public function test_deduct_records_a_sale_movement_with_reference(): void
    {
        $product = Product::factory()->stock(3)->create();
        $ref = User::factory()->create();

        $movement = $this->inventory->deduct($product, 3, $ref);

        $this->assertSame(0, Product::find($product->id)->stock_quantity);
        $this->assertSame(InventoryMovementType::Sale, $movement->type);
        $this->assertSame(-3, $movement->quantity_change);
        $this->assertSame(0, $movement->stock_after);
        $this->assertTrue($movement->reference->is($ref));
        $this->assertSame(StockAvailability::OutOfStock, $this->inventory->availability($product->fresh()));
    }

    public function test_tracking_disabled_globally_makes_deduct_a_no_op(): void
    {
        app(SettingService::class)->set('inventory', 'enabled', false);
        $product = Product::factory()->stock(1)->create();

        $this->assertFalse($this->inventory->isTracked($product));
        $this->assertNull($this->inventory->deduct($product, 50, User::factory()->create()));
        $this->assertSame(1, Product::find($product->id)->stock_quantity);
        $this->assertSame(0, InventoryMovement::count());
        $this->assertSame(StockAvailability::Unlimited, $this->inventory->availability($product));
        $this->assertTrue($this->inventory->canFulfil($product, 1000));
    }

    public function test_tracking_disabled_per_product_makes_deduct_a_no_op(): void
    {
        $product = Product::factory()->stock(0, tracked: false)->create();

        $this->assertNull($this->inventory->deduct($product, 5));
        $this->assertSame(0, Product::find($product->id)->stock_quantity);
    }

    public function test_restore_puts_stock_back(): void
    {
        $product = Product::factory()->stock(5)->create();
        $ref = User::factory()->create();

        $this->inventory->deduct($product, 2, $ref);
        $movement = $this->inventory->restore($product, 2, InventoryMovementType::CancelRestore, $ref);

        $this->assertSame(5, Product::find($product->id)->stock_quantity);
        $this->assertSame(InventoryMovementType::CancelRestore, $movement->type);
    }

    public function test_restore_after_tracking_switched_off_still_returns_deducted_stock(): void
    {
        $product = Product::factory()->stock(5)->create();
        $ref = User::factory()->create();
        $this->inventory->deduct($product, 2, $ref);

        app(SettingService::class)->set('inventory', 'enabled', false);

        $this->assertNotNull($this->inventory->restore($product, 2, 'return_restock', $ref));
        $this->assertSame(5, Product::find($product->id)->stock_quantity);
        // Without a matching sale it is a no-op.
        $this->assertNull($this->inventory->restore($product, 2, 'cancel_restore', User::factory()->create()));
    }

    public function test_low_stock_uses_product_threshold_then_global_setting(): void
    {
        app(SettingService::class)->set('inventory', 'low_stock_threshold', 5);

        $this->assertSame(StockAvailability::LowStock, Product::factory()->stock(5)->create()->availability());
        $this->assertSame(StockAvailability::InStock, Product::factory()->stock(6)->create()->availability());
        $this->assertSame(StockAvailability::InStock, Product::factory()->stock(5)->create(['low_stock_threshold' => 2])->availability());
        $this->assertTrue($this->inventory->isLowStock(Product::factory()->stock(2)->create(['low_stock_threshold' => 2])));
    }

    public function test_stock_state_scope_matches_availability(): void
    {
        $low = Product::factory()->stock(2)->create();
        $out = Product::factory()->stock(0)->create();
        $in = Product::factory()->stock(100)->create();
        $untracked = Product::factory()->untracked()->create();

        $this->assertSame([$low->id], Product::stockState('low_stock')->pluck('id')->all());
        $this->assertSame([$out->id], Product::stockState('out_of_stock')->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$in->id, $untracked->id], Product::stockState('in_stock')->pluck('id')->all());
        $this->assertSame([$untracked->id], Product::stockState('untracked')->pluck('id')->all());
    }

    public function test_zero_quantity_adjust_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->inventory->adjust(Product::factory()->create(), 0);
    }
}
