<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_shipments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('provider', 30);
            $table->string('consignment_id', 64)->nullable()->index();
            $table->string('tracking_code', 64)->nullable()->index();
            $table->string('invoice', 64);
            // booking | booked | failed | manual | cancelled (Modules\Courier\Enums\ShipmentStatus)
            $table->string('status', 20)->index();
            // The courier's own delivery status, stored as received (unknown values are kept).
            $table->string('courier_status', 50)->nullable()->index();
            $table->decimal('cod_amount', 12, 2)->default(0);
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->text('last_error')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('booked_at')->nullable()->index();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            // One booking per order and provider: the idempotency guard (CLAUDE.md §7).
            $table->unique(['order_id', 'provider']);
            $table->index(['provider', 'invoice']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_shipments');
    }
};
