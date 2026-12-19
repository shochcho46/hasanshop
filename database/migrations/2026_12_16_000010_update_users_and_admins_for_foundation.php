<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 00: make users.email nullable (customers may register with phone only),
 * add phone verification + OTP bookkeeping columns to users, and OTP columns to admins.
 * Portable (MySQL + SQLite); every add is guarded so it is safe on partially migrated DBs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        $this->addOtpColumns('users', withPhoneVerification: true);
        $this->addOtpColumns('admins', withPhoneVerification: false);
    }

    public function down(): void
    {
        foreach (['users', 'admins'] as $tableName) {
            $columns = array_values(array_filter(
                ['otp_expires_at', 'otp_attempts', 'otp_sent_count', 'otp_sent_date', $tableName === 'users' ? 'phone_verified_at' : null],
                fn ($column) => $column && Schema::hasColumn($tableName, $column)
            ));

            if ($columns !== []) {
                Schema::table($tableName, function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
        // users.email is intentionally left nullable on rollback: rows without an email may exist by then.
    }

    private function addOtpColumns(string $tableName, bool $withPhoneVerification): void
    {
        Schema::table($tableName, function (Blueprint $table) use ($tableName, $withPhoneVerification) {
            if ($withPhoneVerification && ! Schema::hasColumn($tableName, 'phone_verified_at')) {
                $table->timestamp('phone_verified_at')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'status')) {
                $table->boolean('status')->default(1);
            }
            if (! Schema::hasColumn($tableName, 'otp')) {
                $table->string('otp')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'otp_expires_at')) {
                $table->timestamp('otp_expires_at')->nullable();
            }
            if (! Schema::hasColumn($tableName, 'otp_attempts')) {
                $table->unsignedTinyInteger('otp_attempts')->default(0);
            }
            if (! Schema::hasColumn($tableName, 'otp_sent_count')) {
                $table->unsignedSmallInteger('otp_sent_count')->default(0);
            }
            if (! Schema::hasColumn($tableName, 'otp_sent_date')) {
                $table->date('otp_sent_date')->nullable();
            }
        });
    }
};
