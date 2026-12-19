<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which courier account booked the shipment (null = the legacy Settings credentials).
        // No DB-level foreign key (portable ALTER on SQLite); CourierAccountService clears it on delete.
        Schema::table('courier_shipments', function (Blueprint $table) {
            $table->unsignedBigInteger('courier_account_id')->nullable()->after('provider')->index();
        });
    }

    public function down(): void
    {
        Schema::table('courier_shipments', function (Blueprint $table) {
            $table->dropIndex(['courier_account_id']);
            $table->dropColumn('courier_account_id');
        });
    }
};
