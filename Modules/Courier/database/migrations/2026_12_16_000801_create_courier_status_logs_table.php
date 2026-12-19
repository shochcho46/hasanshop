<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courier_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained('courier_shipments')->cascadeOnDelete();
            $table->string('status', 50)->nullable();
            $table->text('message')->nullable();
            $table->json('payload')->nullable();
            // api | webhook | manual
            $table->string('source', 20);
            $table->timestamp('created_at')->nullable();

            $table->index(['shipment_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_status_logs');
    }
};
