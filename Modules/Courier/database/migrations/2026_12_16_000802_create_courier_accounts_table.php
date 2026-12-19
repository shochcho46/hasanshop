<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per courier account (company driver + its own API keys). Secrets are encrypted by the model casts.
        Schema::create('courier_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('driver', 30)->index();          // e.g. "steadfast"
            $table->string('name', 100);
            $table->text('credentials')->nullable();         // encrypted JSON (api_key, secret_key, ...)
            $table->string('base_url', 255)->nullable();
            $table->text('webhook_token')->nullable();       // encrypted
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->json('settings')->nullable();            // pickup name / phone / address
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_accounts');
    }
};
