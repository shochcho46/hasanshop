<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\Report\Database\Seeders\ExpenseCategorySeeder;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            // Delivery expenses (courier bills) are reported as "delivery expense"; everything else is
            // "other operating expenses" (CLAUDE.md §8). One source only: shipments store no charges.
            $table->boolean('is_delivery_expense')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        // The five default categories (Packaging, Marketing, Office, Courier, Other). Idempotent.
        ExpenseCategorySeeder::seedDefaults();
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_categories');
    }
};
