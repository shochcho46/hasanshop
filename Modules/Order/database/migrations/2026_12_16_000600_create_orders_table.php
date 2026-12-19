<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // Identity
            $table->string('order_number', 32)->unique();
            $table->char('tracking_token', 40)->unique();
            $table->string('idempotency_key', 64)->nullable()->unique();

            // Customer snapshot
            $table->foreignId('customer_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 100);
            $table->string('customer_phone', 20)->index();
            $table->text('customer_address');
            $table->string('delivery_zone', 20)->nullable();

            // Totals (snapshots; never recomputed from products or settings)
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('items_total', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);

            // Payment
            $table->string('payment_method', 30)->index();
            $table->string('payment_status', 20)->index();
            $table->decimal('paid_amount', 12, 2)->default(0);

            // Status
            $table->string('status', 20)->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('stock_restored_at')->nullable();

            // Notes
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();

            // Request info
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
