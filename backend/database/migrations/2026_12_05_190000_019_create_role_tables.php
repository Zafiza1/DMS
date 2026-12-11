<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 019 (T-045, DATABASE-SCHEMA section 10 and 13): role model tables for CR-0001 (schema only).
 *
 * - `roles.channel` (web, field, none; default web) and `roles.retired_at`: existing rows keep their data
 *   (channel `web`, not retired). The six active roles and the retired set are written by the T-049 seeder
 *   and the T-054 cutover command, never here.
 * - `user_role.granted_at / granted_by / role_change_request_id`: NULL for old rows.
 * - `role_change_requests` (four-eyes), `role_migration_batches`, and the three cutover snapshot tables.
 *
 * Engine notes: the two tables with row-level CHECKs are written as raw DDL on both engines, because the
 * SQLite schema builder cannot emit table CHECKs (SQLite needs them inside CREATE TABLE). The CHECKs are
 * the database-enforced separation of duties (DATABASE-SCHEMA 10.2): do not weaken them. On SQLite uuid is
 * varchar, json is text and timestamps are datetime, exactly what the schema builder renders. Append-only
 * and immutability triggers for these tables belong to migration 021 (T-046), not here.
 * Deviation from DB 10.3: snapshot FKs to users, roles and permissions are RESTRICT (the doc says CASCADE for
 * `user_role_snapshots.user_id`, which contradicts "append-only, never deleted" in the same section).
 *
 * ROLLBACK: down() stops, and changes nothing, when it would destroy data that exists only here: any
 * change request, batch or snapshot row, any `user_role` grant metadata, or any role with `retired_at` set or
 * a channel other than `web`. Run the 020 `--rollback` and clear that data first (a deliberate manual step).
 */
return new class extends Migration
{
    private const CHANNELS = ['web', 'field', 'none'];

    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        Schema::table('roles', function (Blueprint $table) use ($pg) {
            $pg ? $table->string('channel', 6)->default('web') : $table->enum('channel', self::CHANNELS)->default('web');
            $table->timestamp('retired_at')->nullable();
        });
        if ($pg) {
            DB::statement("ALTER TABLE roles ADD CONSTRAINT roles_channel_check CHECK (channel IN ('web','field','none'))");
        }

        $this->createRoleChangeRequests($pg);

        Schema::table('user_role', function (Blueprint $table) {
            $table->timestamp('granted_at')->nullable();
            $table->foreignUuid('granted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignUuid('role_change_request_id')->nullable()->constrained('role_change_requests')->restrictOnDelete();
        });

        $this->createRoleMigrationBatches($pg);

        Schema::create('user_role_snapshots', function (Blueprint $table) {
            $table->foreignUuid('batch_id')->constrained('role_migration_batches')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignUuid('role_id')->constrained('roles')->restrictOnDelete();
            $table->primary(['batch_id', 'user_id', 'role_id']);
        });

        Schema::create('user_status_snapshots', function (Blueprint $table) {
            $table->foreignUuid('batch_id')->constrained('role_migration_batches')->restrictOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->restrictOnDelete();
            $table->boolean('was_active');
            $table->primary(['batch_id', 'user_id']);
        });

        Schema::create('role_permission_snapshots', function (Blueprint $table) {
            $table->foreignUuid('batch_id')->constrained('role_migration_batches')->restrictOnDelete();
            $table->foreignUuid('role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignUuid('permission_id')->constrained('permissions')->restrictOnDelete();
            $table->primary(['batch_id', 'role_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        $this->refuseWhenDataWouldBeLost();

        Schema::dropIfExists('role_permission_snapshots');
        Schema::dropIfExists('user_status_snapshots');
        Schema::dropIfExists('user_role_snapshots');
        Schema::dropIfExists('role_migration_batches');

        if (Schema::hasColumn('user_role', 'role_change_request_id')) {
            Schema::table('user_role', function (Blueprint $table) {
                $table->dropConstrainedForeignId('role_change_request_id');
                $table->dropConstrainedForeignId('granted_by');
                $table->dropColumn('granted_at');
            });
        }

        Schema::dropIfExists('role_change_requests');

        if (Schema::hasColumn('roles', 'channel')) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('ALTER TABLE roles DROP CONSTRAINT IF EXISTS roles_channel_check');
            }
            Schema::table('roles', function (Blueprint $table) {
                $table->dropColumn(['channel', 'retired_at']);
            });
        }
    }

    private function createRoleChangeRequests(bool $pg): void
    {
        $uuid = $pg ? 'uuid' : 'varchar';
        $json = $pg ? 'json' : 'text';
        $ts = $pg ? 'timestamp(0) without time zone' : 'datetime';
        $bool = $pg ? 'boolean' : 'tinyint(1)';

        DB::statement(<<<SQL
            CREATE TABLE role_change_requests (
                id $uuid NOT NULL PRIMARY KEY,
                target_user_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                requested_by $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                add_roles $json NOT NULL DEFAULT '[]',
                remove_roles $json NOT NULL DEFAULT '[]',
                change_type varchar(12) NOT NULL,
                payload $json NULL,
                reason varchar(255) NOT NULL,
                requires_confirmation $bool NOT NULL,
                status varchar(10) NOT NULL DEFAULT 'pending',
                decided_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                decided_at $ts NULL,
                expires_at $ts NOT NULL,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT role_change_requests_change_type_check CHECK (change_type IN ('roles','credentials','deactivate')),
                CONSTRAINT role_change_requests_status_check CHECK (status IN ('pending','applied','rejected','cancelled','expired')),
                CONSTRAINT role_change_requests_not_self_check CHECK (requested_by <> target_user_id),
                CONSTRAINT role_change_requests_confirmer_not_requester_check CHECK (decided_by IS NULL OR status = 'cancelled' OR decided_by <> requested_by),
                CONSTRAINT role_change_requests_confirmer_not_target_check CHECK (decided_by IS NULL OR status = 'cancelled' OR decided_by <> target_user_id),
                CONSTRAINT role_change_requests_cancel_by_requester_check CHECK (status <> 'cancelled' OR decided_by IS NULL OR decided_by = requested_by),
                CONSTRAINT role_change_requests_confirmation_needed_check CHECK (NOT requires_confirmation OR status <> 'applied' OR decided_by IS NOT NULL)
            )
            SQL);

        DB::statement("CREATE UNIQUE INDEX uq_rcr_one_pending_per_user ON role_change_requests (target_user_id) WHERE status = 'pending'");
        DB::statement('CREATE INDEX role_change_requests_status_expires_at_index ON role_change_requests (status, expires_at)');
        DB::statement('CREATE INDEX role_change_requests_target_user_id_created_at_index ON role_change_requests (target_user_id, created_at)');
    }

    private function createRoleMigrationBatches(bool $pg): void
    {
        $uuid = $pg ? 'uuid' : 'varchar';
        $ts = $pg ? 'timestamp(0) without time zone' : 'datetime';

        DB::statement(<<<SQL
            CREATE TABLE role_migration_batches (
                id $uuid NOT NULL PRIMARY KEY,
                label varchar(60) NOT NULL,
                taken_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                taken_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                signed_off_by_manager $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                signed_off_by_super_admin $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                signed_off_at $ts NULL,
                applied_at $ts NULL,
                status varchar(12) NOT NULL DEFAULT 'taken',
                notes text NULL,
                CONSTRAINT role_migration_batches_label_unique UNIQUE (label),
                CONSTRAINT role_migration_batches_status_check CHECK (status IN ('taken','applied','rolled_back','closed')),
                CONSTRAINT role_migration_batches_applied_status_check CHECK (status <> 'applied' OR (applied_at IS NOT NULL AND signed_off_by_manager IS NOT NULL AND signed_off_by_super_admin IS NOT NULL)),
                CONSTRAINT role_migration_batches_signoff_before_apply_check CHECK (applied_at IS NULL OR (signed_off_by_manager IS NOT NULL AND signed_off_by_super_admin IS NOT NULL))
            )
            SQL);
    }

    private function refuseWhenDataWouldBeLost(): void
    {
        foreach (['user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots', 'role_change_requests', 'role_migration_batches'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Migration 019 down refused: {$table} still has rows (cutover history and snapshots are the rollback and the audit trail). Run 'dms:role-cutover --rollback' and clear the data deliberately first.");
            }
        }

        if (Schema::hasColumn('user_role', 'granted_at')
            && DB::table('user_role')->where(fn ($q) => $q->whereNotNull('granted_at')->orWhereNotNull('granted_by')->orWhereNotNull('role_change_request_id'))->exists()) {
            throw new RuntimeException('Migration 019 down refused: user_role rows carry grant metadata (granted_at/granted_by/role_change_request_id) that would be lost.');
        }

        if (Schema::hasColumn('roles', 'channel')
            && DB::table('roles')->where(fn ($q) => $q->whereNotNull('retired_at')->orWhere('channel', '<>', 'web'))->exists()) {
            throw new RuntimeException('Migration 019 down refused: roles carry retired_at or a non-web channel (retired role codes are never reused; roll the cutover back first).');
        }
    }
};
