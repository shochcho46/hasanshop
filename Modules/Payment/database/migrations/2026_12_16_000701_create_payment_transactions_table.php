<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->cascadeOnDelete();
            $table->string('gateway', 30)->index();
            // Our tran_id sent to the gateway ("ORD-202612-00001-1"); unique so a payment can never be recorded twice.
            $table->string('transaction_id', 100)->unique();
            $table->string('val_id', 100)->nullable();
            // pending | verified | failed | rejected
            $table->string('status', 20)->index();
            $table->decimal('amount', 12, 2);
            $table->string('currency', 3)->default('BDT');
            // Never contains credentials (store password is stripped before saving).
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
