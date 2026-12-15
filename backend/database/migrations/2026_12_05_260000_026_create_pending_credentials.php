<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 026 (T-053, SEC-T053-01, APR-0012, DATABASE-SCHEMA 10.2a): `pending_credentials`.
 *
 * A pending credential change of a Super Admin or Manager needs the requester-chosen new e-mail and password hash until
 * the confirmer decides. They must not sit in `role_change_requests.payload` (DATABASE-SCHEMA 10.2: no secret there, and
 * the column is immutable after insert under T-046's trigger). They live here, one row per change request. The row is
 * DELETED when the change is decided (applied, rejected, cancelled) or expires, so no password hash survives the
 * request. `payload` keeps only {"action":"credential_change"} and is never updated.
 *
 * `sets_password` and `new_email` are the non-secret facts the API may list; `password_hash` is read only when
 * applying. Confidential: exclude this table from dms_readonly and from report views; T-046 grants dms_app
 * SELECT, INSERT, DELETE (no UPDATE). Engine notes: raw DDL for the CHECK, uuid is varchar on SQLite.
 * Reversible: down() drops the table (it only ever holds undecided requests; they would lose their new credentials,
 * so down() refuses while rows exist).
 */
return new class extends Migration
{
    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';
        $uuid = $pg ? 'uuid' : 'varchar';
        $ts = $pg ? 'timestamp(0) without time zone' : 'datetime';
        $bool = $pg ? 'boolean' : 'tinyint(1)';
        $false = $pg ? 'false' : '0';
        $flag = $pg ? 'sets_password' : '(sets_password <> 0)';

        DB::statement(<<<SQL
            CREATE TABLE pending_credentials (
                role_change_request_id $uuid NOT NULL PRIMARY KEY REFERENCES role_change_requests (id) ON DELETE RESTRICT,
                new_email varchar(190) NULL,
                password_hash varchar(255) NULL,
                sets_password $bool NOT NULL DEFAULT $false,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT pending_credentials_something_check CHECK (new_email IS NOT NULL OR password_hash IS NOT NULL),
                CONSTRAINT pending_credentials_flag_check CHECK ((password_hash IS NOT NULL) = $flag)
            )
            SQL);
    }

    public function down(): void
    {
        if (Schema::hasTable('pending_credentials') && DB::table('pending_credentials')->exists()) {
            throw new RuntimeException('Migration 026 down refused: undecided credential changes exist; decide or cancel them first.');
        }

        Schema::dropIfExists('pending_credentials');
    }
};
