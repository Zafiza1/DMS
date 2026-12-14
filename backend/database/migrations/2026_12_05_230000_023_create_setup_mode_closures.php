<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 023 (T-053, SEC-T053-02, DATABASE-SCHEMA 10.4): the setup-mode flag.
 *
 * `setup_mode_closures` holds at most one row (`id = 1` by CHECK and primary key). A row means setup mode is closed for
 * good (SECURITY-PLAN 4.5, SOD-08): `LAST_PRIVILEGED_ROLE` is then a hard 409. Only `dms:close-setup-mode` inserts it,
 * in the same transaction as the `system.setup_closed` audit row. The flag lives outside `audit_logs` so audit
 * retention can never reopen setup mode. The table is INSERT-ONLY: migration 027 adds the UPDATE and DELETE refusing triggers
 * (and grants.sql gives dms_app SELECT and INSERT only); reopening is an owner-role migration, itself audited.
 *
 * Numbered 023 so it sorts after 021 (T-046 append-only triggers) and 022 (crew PII). Engine notes: raw DDL on both
 * engines (the SQLite schema builder cannot emit the CHECK); uuid is varchar and timestamps are datetime on SQLite.
 *
 * ROLLBACK: down() refuses while a closure row exists (dropping it would silently reopen setup mode). Reopening is a
 * deliberate, audited owner step: delete the row by hand, then roll back.
 */
return new class extends Migration
{
    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';
        $uuid = $pg ? 'uuid' : 'varchar';
        $ts = $pg ? 'timestamp(0) without time zone' : 'datetime';
        $smallint = $pg ? 'smallint' : 'integer';

        DB::statement(<<<SQL
            CREATE TABLE setup_mode_closures (
                id $smallint NOT NULL PRIMARY KEY,
                closed_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                manager_signoff_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                super_admin_signoff_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                super_admin_count $smallint NOT NULL,
                manager_count $smallint NOT NULL,
                CONSTRAINT setup_mode_closures_single_row_check CHECK (id = 1)
            )
            SQL);
    }

    public function down(): void
    {
        if (Schema::hasTable('setup_mode_closures') && DB::table('setup_mode_closures')->exists()) {
            throw new RuntimeException('Migration 023 down refused: setup mode is closed. Dropping the flag would reopen it; reopen deliberately as the owner role first.');
        }

        Schema::dropIfExists('setup_mode_closures');
    }
};
