<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bangla i18n: optional Bangla name, short description and description. Read through
 * Product::tr('name'), which falls back to the English column when the Bangla one is empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('name_bn')->nullable()->after('name');
            $table->text('short_description_bn')->nullable()->after('short_description');
            $table->longText('description_bn')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['name_bn', 'short_description_bn', 'description_bn']);
        });
    }
};
