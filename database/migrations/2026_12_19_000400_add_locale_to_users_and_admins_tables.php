<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bangla i18n: the language a customer / admin last chose (en|bn). Null = not chosen,
 * so the visitor falls back to the cookie, then the general.default_locale setting.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'admins'] as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'locale')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->string('locale', 5)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['users', 'admins'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'locale')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropColumn('locale');
                });
            }
        }
    }
};
