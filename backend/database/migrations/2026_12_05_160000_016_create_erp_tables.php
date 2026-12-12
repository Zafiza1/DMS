<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 016 (T-043, DATABASE-SCHEMA section 7 and 13, ADR-0005): ERP adapter tables. Schema only, no seed.
 *
 * Tables: erp_connections (7.1), erp_sync_runs (7.3), erp_sync_cursors (7.2), erp_sync_run_items (7.4),
 * erp_sync_failures (7.5), plus the FK `request_warnings.raised_by_run_id` -> erp_sync_runs ON DELETE SET NULL
 * (DB 3.2; 014 left it a plain uuid). SET NULL because runs are pruned after 180 days and warnings live a year.
 *
 * Engine notes: raw DDL on both engines so the named CHECKs sit inside CREATE TABLE (the SQLite builder cannot
 * emit them; same approach as 018b). On SQLite uuid is varchar, json is text, timestamps are datetime.
 * `uq_erp_run_active` (one queued/running run per system) is a partial unique index, accepted by both engines.
 * SQLite cannot add a FK to an existing column, so the FK on request_warnings is added by rebuilding that table
 * from its own stored DDL (CHECKs, FKs and indexes are kept; see sqliteSetColumnReference()).
 *
 * Delete actions: users RESTRICT everywhere (attribution, DB 18.2); erp_sync_runs.system and the other `system`
 * FKs RESTRICT (history must not lose its connection; DB is silent, this is consistent with 3.2);
 * erp_sync_cursors.owner_run_id SET NULL and erp_sync_failures.last_run_id SET NULL (DB 7.2, 7.5);
 * erp_sync_run_items.run_id CASCADE and .distribution_request_id SET NULL (DB 7.4).
 *
 * Secret: erp_connections.secret holds ciphertext (Laravel `encrypted` cast, SR-31); the model hides it.
 *
 * NOT in this migration (T-046, migration 021): append-only trigger + TRUNCATE guard on erp_sync_run_items,
 * dms_app INSERT/SELECT-only grant there, dms_readonly column list without erp_connections.secret, grants on the
 * other tables. Attention for T-046: two FKs of the append-only table fire an UPDATE/DELETE on it
 * (distribution_request_id SET NULL, run_id CASCADE); see the task report ("Doc issues").
 *
 * ROLLBACK: down() stops, and changes nothing, when any ERP table has rows (settings with a secret, the run log,
 * the quarantine list): dropping them is a deliberate manual step. Otherwise it removes the request_warnings FK
 * first, then the tables in reverse order.
 */
return new class extends Migration
{
    private const TABLES_DROP_ORDER = [
        'erp_sync_run_items', 'erp_sync_failures', 'erp_sync_cursors', 'erp_sync_runs', 'erp_connections',
    ];

    private const WARNING_FK = 'request_warnings_raised_by_run_id_foreign';

    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        $this->createConnections($pg);
        $this->createRuns($pg);
        $this->createCursors($pg);
        $this->createRunItems($pg);
        $this->createFailures($pg);
        $this->addWarningForeignKey($pg);
    }

    public function down(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        // ACCESS EXCLUSIVE until the transaction ends: no row can slip in between the emptiness check and the drop
        // (same reasoning as 018b; Laravel runs migrations in a transaction on PostgreSQL).
        if ($pg) {
            DB::statement('LOCK TABLE '.implode(', ', self::TABLES_DROP_ORDER).' IN ACCESS EXCLUSIVE MODE');
        }

        foreach (self::TABLES_DROP_ORDER as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Migration 016 down refused: {$table} still has rows (ERP settings, run log or quarantine list). Export or purge it deliberately first.");
            }
        }

        $this->dropWarningForeignKey($pg);

        foreach (self::TABLES_DROP_ORDER as $table) {
            Schema::dropIfExists($table);
        }
    }

    /** @return array{0:string,1:string,2:string,3:string,4:string} uuid, json, timestamp, boolean, boolean-false */
    private function types(bool $pg): array
    {
        return [
            $pg ? 'uuid' : 'varchar',
            $pg ? 'json' : 'text',
            $pg ? 'timestamp(0) without time zone' : 'datetime',
            $pg ? 'boolean' : 'tinyint(1)',
            $pg ? 'false' : '0',
        ];
    }

    private function createConnections(bool $pg): void
    {
        [$uuid, , $ts, $bool, $false] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE erp_connections (
                id $uuid NOT NULL PRIMARY KEY,
                system varchar(40) NOT NULL,
                base_url varchar(255) NOT NULL,
                auth_type varchar(10) NOT NULL,
                secret text NULL,
                secret_changed_at $ts NULL,
                is_active $bool NOT NULL DEFAULT $false,
                interval_minutes smallint NOT NULL DEFAULT 15,
                updated_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT erp_connections_system_unique UNIQUE (system),
                CONSTRAINT erp_connections_auth_type_check CHECK (auth_type IN ('api_key','bearer')),
                CONSTRAINT erp_connections_interval_check CHECK (interval_minutes >= 5)
            )
            SQL);
    }

    private function createRuns(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE erp_sync_runs (
                id $uuid NOT NULL PRIMARY KEY,
                system varchar(40) NOT NULL REFERENCES erp_connections (system) ON DELETE RESTRICT,
                "trigger" varchar(10) NOT NULL,
                triggered_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                status varchar(10) NOT NULL,
                queued_at $ts NULL,
                started_at $ts NULL,
                finished_at $ts NULL,
                heartbeat_at $ts NULL,
                docs_read integer NOT NULL DEFAULT 0,
                docs_created integer NOT NULL DEFAULT 0,
                docs_updated integer NOT NULL DEFAULT 0,
                docs_skipped integer NOT NULL DEFAULT 0,
                docs_failed integer NOT NULL DEFAULT 0,
                docs_warned integer NOT NULL DEFAULT 0,
                error_code varchar(40) NULL,
                error_message varchar(255) NULL,
                cursor_before $ts NULL,
                cursor_after $ts NULL,
                CONSTRAINT erp_sync_runs_trigger_check CHECK ("trigger" IN ('schedule','manual')),
                CONSTRAINT erp_sync_runs_status_check CHECK (status IN ('queued','running','succeeded','partial','failed')),
                CONSTRAINT erp_sync_runs_counts_check CHECK (docs_read >= 0 AND docs_created >= 0 AND docs_updated >= 0 AND docs_skipped >= 0 AND docs_failed >= 0 AND docs_warned >= 0)
            )
            SQL);

        // Database backstop to the cache lock of ADR-0005 D3: a second INSERT of an active run is a unique violation (409 SYNC_IN_PROGRESS).
        DB::statement("CREATE UNIQUE INDEX uq_erp_run_active ON erp_sync_runs (system) WHERE status IN ('queued','running')");
        DB::statement('CREATE INDEX erp_sync_runs_system_started_at_index ON erp_sync_runs (system, started_at DESC)');
        DB::statement('CREATE INDEX erp_sync_runs_status_finished_at_index ON erp_sync_runs (status, finished_at)');
    }

    private function createCursors(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE erp_sync_cursors (
                system varchar(40) NOT NULL PRIMARY KEY REFERENCES erp_connections (system) ON DELETE RESTRICT,
                last_changed_at $ts NULL,
                last_doc_key varchar(160) NULL,
                owner_run_id $uuid NULL REFERENCES erp_sync_runs (id) ON DELETE SET NULL,
                heartbeat_at $ts NULL,
                updated_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP
            )
            SQL);
    }

    private function createRunItems(bool $pg): void
    {
        [$uuid, $json, $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE erp_sync_run_items (
                id $uuid NOT NULL PRIMARY KEY,
                run_id $uuid NOT NULL REFERENCES erp_sync_runs (id) ON DELETE CASCADE,
                doc_type varchar(20) NOT NULL,
                doc_no varchar(100) NOT NULL,
                revision integer NULL,
                outcome varchar(10) NOT NULL,
                reason_code varchar(40) NULL,
                field_names $json NULL,
                distribution_request_id $uuid NULL REFERENCES distribution_requests (id) ON DELETE SET NULL,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT erp_sync_run_items_outcome_check CHECK (outcome IN ('created','updated','skipped','failed','warning'))
            )
            SQL);

        DB::statement('CREATE INDEX erp_sync_run_items_run_id_outcome_index ON erp_sync_run_items (run_id, outcome)');
        DB::statement('CREATE INDEX erp_sync_run_items_doc_type_doc_no_created_at_index ON erp_sync_run_items (doc_type, doc_no, created_at)');
    }

    private function createFailures(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE erp_sync_failures (
                id $uuid NOT NULL PRIMARY KEY,
                system varchar(40) NOT NULL REFERENCES erp_connections (system) ON DELETE RESTRICT,
                doc_type varchar(20) NOT NULL,
                doc_no varchar(100) NOT NULL,
                consecutive_failures smallint NOT NULL,
                reason_code varchar(40) NOT NULL,
                first_failed_at $ts NOT NULL,
                last_failed_at $ts NOT NULL,
                last_run_id $uuid NULL REFERENCES erp_sync_runs (id) ON DELETE SET NULL,
                last_revision integer NULL,
                quarantined_at $ts NULL,
                retried_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                retried_at $ts NULL,
                CONSTRAINT erp_sync_failures_document_unique UNIQUE (system, doc_type, doc_no),
                CONSTRAINT erp_sync_failures_count_check CHECK (consecutive_failures >= 1)
            )
            SQL);

        DB::statement('CREATE INDEX erp_sync_failures_quarantined_at_index ON erp_sync_failures (quarantined_at)');
    }

    private function addWarningForeignKey(bool $pg): void
    {
        if ($pg) {
            DB::statement('ALTER TABLE request_warnings ADD CONSTRAINT '.self::WARNING_FK.' FOREIGN KEY (raised_by_run_id) REFERENCES erp_sync_runs (id) ON DELETE SET NULL');

            return;
        }

        $this->sqliteSetColumnReference('request_warnings', 'raised_by_run_id', 'references "erp_sync_runs"("id") on delete set null');
    }

    private function dropWarningForeignKey(bool $pg): void
    {
        if (! Schema::hasTable('request_warnings')) {
            return;
        }

        if ($pg) {
            DB::statement('ALTER TABLE request_warnings DROP CONSTRAINT IF EXISTS '.self::WARNING_FK);

            return;
        }

        $this->sqliteSetColumnReference('request_warnings', 'raised_by_run_id', null);
    }

    /**
     * SQLite has no ALTER ... ADD CONSTRAINT: rebuild the table from its stored DDL with an inline column reference
     * added (or removed when $reference is null), copy the rows and recreate the indexes. Nothing else in the DDL
     * changes, so CHECKs and other FKs survive (the schema builder would drop the CHECKs). Runs inside the migration
     * transaction; no other table references the rebuilt table.
     */
    private function sqliteSetColumnReference(string $table, string $column, ?string $reference): void
    {
        $ddl = DB::selectOne("select sql from sqlite_master where type = 'table' and name = ?", [$table])->sql;
        $indexes = array_map(
            fn ($row) => $row->sql,
            DB::select("select sql from sqlite_master where type = 'index' and tbl_name = ? and sql is not null", [$table])
        );

        $pattern = '/("'.preg_quote($column, '/').'" varchar)( references "[a-z_]+"\("id"\) on delete set null)?(,)/';
        $rebuilt = preg_replace($pattern, '${1}'.($reference === null ? '' : ' '.$reference).'${3}', $ddl, 1, $count);
        if ($count !== 1) {
            throw new RuntimeException("Migration 016: cannot find column {$column} in the stored DDL of {$table}.");
        }
        $rebuilt = preg_replace('/^CREATE TABLE "'.preg_quote($table, '/').'"/', 'CREATE TABLE "'.$table.'__rebuild"', $rebuilt, 1, $named);
        if ($named !== 1) {
            throw new RuntimeException("Migration 016: unexpected stored DDL of {$table}.");
        }

        DB::statement($rebuilt);
        DB::statement("INSERT INTO \"{$table}__rebuild\" SELECT * FROM \"{$table}\"");
        DB::statement("DROP TABLE \"{$table}\"");
        DB::statement("ALTER TABLE \"{$table}__rebuild\" RENAME TO \"{$table}\"");
        foreach ($indexes as $index) {
            DB::statement($index);
        }
    }
};
