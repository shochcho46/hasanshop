<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            // cod | sslcommerz | manual | ... (driver id; a plain string so new gateways need no migration)
            $table->string('method', 30)->index();
            $table->decimal('amount', 12, 2);
            // pending | completed | failed | refunded
            $table->string('status', 20)->index();
            $table->timestamp('paid_at')->nullable()->index();
            $table->foreignId('collected_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('reference', 120)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
