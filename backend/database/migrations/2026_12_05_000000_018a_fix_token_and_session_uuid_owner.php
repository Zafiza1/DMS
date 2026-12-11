<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 018a (T-038, DATABASE-SCHEMA 8.5 and 13, S7-04): the token owner becomes uuid.
 *
 * The stock Sanctum migration uses morphs('tokenable') (bigint) while users.id is a UUID: on PostgreSQL
 * every token insert fails with SQLSTATE 22P02 (SQLite accepts it, so local tests never saw it). The stock
 * sessions.user_id is bigint for the same reason.
 *
 * Changes: personal_access_tokens.tokenable_id uuid; device_id uuid NULL (indexed); partial unique index
 * uq_pat_device (tokenable_id, device_id) WHERE device_id IS NOT NULL; PostgreSQL CHECK
 * pat_device_needs_expiry (device_id IS NULL OR expires_at IS NOT NULL; SQLite cannot add a CHECK to an
 * existing table, the application sets expires_at); sessions.user_id uuid (nullable, indexed).
 *
 * DEPLOY ORDER: run `php artisan dms:revoke-all-tokens` first, then `php artisan migrate`.
 * Runbook order: `php artisan down`, revoke, migrate, `php artisan up`. The type change
 * cannot convert existing rows, so up() and down() stop with an exception, and change nothing, when
 * personal_access_tokens or sessions contains any row.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->lockTables();
        $this->assertEmpty('up');

        if (DB::getDriverName() === 'pgsql') {
            // The casts error on any surviving row instead of silently nulling the owner.
            DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN tokenable_id TYPE uuid USING tokenable_id::text::uuid');
            DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE uuid USING user_id::text::uuid');
        } else {
            // SQLite: both tables are empty (asserted above), so rebuilding them is lossless.
            Schema::drop('personal_access_tokens');
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->uuidMorphs('tokenable');
                $table->text('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
            Schema::drop('sessions');
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->uuid('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            $table->uuid('device_id')->nullable()->index();
        });
        DB::statement('CREATE UNIQUE INDEX uq_pat_device ON personal_access_tokens (tokenable_id, device_id) WHERE device_id IS NOT NULL');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE personal_access_tokens ADD CONSTRAINT pat_device_needs_expiry CHECK (device_id IS NULL OR expires_at IS NOT NULL)');
        }
    }

    public function down(): void
    {
        $this->lockTables();
        $this->assertEmpty('down');

        DB::statement('DROP INDEX IF EXISTS uq_pat_device');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE personal_access_tokens DROP CONSTRAINT IF EXISTS pat_device_needs_expiry');
            Schema::table('personal_access_tokens', function (Blueprint $table) {
                $table->dropIndex(['device_id']);
                $table->dropColumn('device_id');
            });
            DB::statement('ALTER TABLE personal_access_tokens ALTER COLUMN tokenable_id TYPE bigint USING tokenable_id::text::bigint');
            DB::statement('ALTER TABLE sessions ALTER COLUMN user_id TYPE bigint USING user_id::text::bigint');
        } else {
            Schema::drop('personal_access_tokens');
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->morphs('tokenable');
                $table->text('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
            Schema::drop('sessions');
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    /** PostgreSQL: block concurrent writers between the row-count guard and the ALTER (same transaction). */
    private function lockTables(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE personal_access_tokens, sessions IN ACCESS EXCLUSIVE MODE');
        }
    }

    private function assertEmpty(string $direction): void
    {
        $tokens = DB::table('personal_access_tokens')->count();
        $sessions = DB::table('sessions')->count();

        if ($tokens > 0 || $sessions > 0) {
            throw new RuntimeException(sprintf(
                'Migration 018a (%s) refused: personal_access_tokens has %d row(s) and sessions has %d row(s). '
                .'The owner column type cannot be converted with data. Run `php artisan dms:revoke-all-tokens` first, then migrate again. Nothing was changed.',
                $direction, $tokens, $sessions,
            ));
        }
    }
};
