<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 00: the 2025_01_15 oauth_* migrations use the Passport 12 schema (integer client ids,
 * personal_access_client/password_client flags). With Passport 13 that schema breaks token auth:
 * a legacy confidential client is treated as a client_credentials client, so a token whose user id
 * equals the client id (e.g. user 1 / client 1) is rejected.
 *
 * This migration rebuilds the oauth tables with the Passport 13 schema (UUID client ids, grant_types)
 * ONLY when they are still empty (no clients, no tokens). If any OAuth data exists it does nothing,
 * so it can never destroy issued tokens; the owner would then have to migrate them by hand.
 */
return new class extends Migration
{
    private const LEGACY_TABLES = [
        'oauth_auth_codes',
        'oauth_access_tokens',
        'oauth_refresh_tokens',
        'oauth_clients',
        'oauth_personal_access_clients',
    ];

    public function up(): void
    {
        if (Schema::hasTable('oauth_clients') && Schema::hasColumn('oauth_clients', 'grant_types')) {
            $this->createDeviceCodesTable();

            return; // already on the Passport 13 schema
        }

        foreach (self::LEGACY_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                // Existing OAuth data: leave it untouched (see class docblock).
                return;
            }
        }

        foreach (self::LEGACY_TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('oauth_auth_codes', function (Blueprint $table) {
            $table->char('id', 80)->primary();
            $table->foreignId('user_id')->index();
            $table->foreignUuid('client_id');
            $table->text('scopes')->nullable();
            $table->boolean('revoked');
            $table->dateTime('expires_at')->nullable();
        });

        Schema::create('oauth_access_tokens', function (Blueprint $table) {
            $table->char('id', 80)->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->foreignUuid('client_id');
            $table->string('name')->nullable();
            $table->text('scopes')->nullable();
            $table->boolean('revoked');
            $table->timestamps();
            $table->dateTime('expires_at')->nullable();
        });

        Schema::create('oauth_refresh_tokens', function (Blueprint $table) {
            $table->char('id', 80)->primary();
            $table->char('access_token_id', 80)->index();
            $table->boolean('revoked');
            $table->dateTime('expires_at')->nullable();
        });

        Schema::create('oauth_clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->nullableMorphs('owner');
            $table->string('name');
            $table->string('secret')->nullable();
            $table->string('provider')->nullable();
            $table->text('redirect_uris');
            $table->text('grant_types');
            $table->boolean('revoked');
            $table->timestamps();
        });

        $this->createDeviceCodesTable();
    }

    public function down(): void
    {
        // Irreversible by design: the legacy schema is broken with Passport 13.
    }

    private function createDeviceCodesTable(): void
    {
        if (Schema::hasTable('oauth_device_codes')) {
            return;
        }

        Schema::create('oauth_device_codes', function (Blueprint $table) {
            $table->char('id', 80)->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->foreignUuid('client_id')->index();
            $table->char('user_code', 8)->unique();
            $table->text('scopes');
            $table->boolean('revoked');
            $table->dateTime('user_approved_at')->nullable();
            $table->dateTime('last_polled_at')->nullable();
            $table->dateTime('expires_at')->nullable();
        });
    }
};
