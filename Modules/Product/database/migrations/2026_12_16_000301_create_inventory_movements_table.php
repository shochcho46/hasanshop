<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            // initial | adjustment | sale | cancel_restore | return_restock | correction
            $table->string('type', 30)->index();
            $table->integer('quantity_change');
            $table->unsignedInteger('stock_after');
            $table->nullableMorphs('reference');
            $table->string('note', 500)->nullable();
            $table->nullableMorphs('created_by');
            $table->timestamp('created_at')->nullable();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
