<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Migration 017 (T-043, DATABASE-SCHEMA section 9 and 13, CR-08, FR-025a): readiness tables. Schema + seed.
 *
 * Tables: checklist_items (9.1, seeded), checklist_item_changes (9.1), trip_checklists (9.2),
 * trip_checklist_results (9.2), trip_check_ins (9.3), trip_loading_checks (9.4); the FK
 * `vehicle_blocks.trip_checklist_id` -> trip_checklists ON DELETE SET NULL (011 left a plain uuid); the
 * `app_settings` key `checklist_critical_default`.
 *
 * Engine notes: raw DDL on both engines so named CHECKs sit inside CREATE TABLE (as 018b). The partial unique
 * `uq_cic_pending` is accepted by both engines. SQLite cannot add a FK to an existing column, so the FK on
 * vehicle_blocks is added by rebuilding that table from its stored DDL (CHECKs, FKs and indexes are kept).
 *
 * SEED (insert-if-missing, never overwrites): the nine items of OQ-3 / DB 9.1 with the PROVISIONAL critical flags
 * (OQ-S6-6, still open with Fleet and HSE): to change the list edit ITEMS below, nothing else reads it.
 * `checklist_critical_default = false` (product owner decision 2026-12-12): a newly added checklist item is not
 * critical by default; making it critical needs Manager confirmation (SOD-18).
 *
 * `field_event_id` on trip_checklists and trip_check_ins is a plain nullable uuid here: field_events is created by
 * 018b, which runs AFTER this file (file order, DB 13). T-046 (021) adds the FKs (RESTRICT, DB 9.2/9.3).
 *
 * NOT in this migration (T-046, migration 021): immutability/append-only protection and grants for these tables.
 *
 * ROLLBACK: down() stops, and changes nothing, when any operational row exists (checklists, results, check-ins,
 * loading checks, change proposals) or when the template was customised (an item that is not in the seed, or one
 * whose updated_by is set). Otherwise it drops the FK first, then the tables in reverse order (the seed items go
 * with checklist_items) and deletes the app_settings key only while it still holds the 017 seed (false, never
 * edited by a user).
 */
return new class extends Migration
{
    private const TABLES_DROP_ORDER = [
        'trip_loading_checks', 'trip_check_ins', 'trip_checklist_results', 'trip_checklists',
        'checklist_item_changes', 'checklist_items',
    ];

    private const OPERATIONAL_TABLES = [
        'trip_loading_checks', 'trip_check_ins', 'trip_checklist_results', 'trip_checklists', 'checklist_item_changes',
    ];

    private const BLOCK_FK = 'vehicle_blocks_trip_checklist_id_foreign';

    private const SETTING_KEY = 'checklist_critical_default';

    /** [item_key, label, critical, sort_order]: DB 9.1 / OQ-3, critical flags provisional (OQ-S6-6). */
    private const ITEMS = [
        ['tyres', 'Ban', true, 10],
        ['brakes', 'Rem', true, 20],
        ['lights', 'Lampu', true, 30],
        ['oil_coolant', 'Oli dan pendingin', false, 40],
        ['fire_extinguisher', 'Alat pemadam api', true, 50],
        ['cylinder_rack_straps', 'Rak dan tali tabung', true, 60],
        ['apar', 'APAR', false, 70],
        ['p3k', 'P3K', false, 80],
        ['documents_on_board', 'Dokumen di kendaraan', false, 90],
    ];

    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        $this->createItems($pg);
        $this->createItemChanges($pg);
        $this->createTripChecklists($pg);
        $this->createResults($pg);
        $this->createCheckIns($pg);
        $this->createLoadingChecks($pg);
        $this->addBlockForeignKey($pg);
        $this->seed();
    }

    public function down(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        if ($pg) {
            DB::statement('LOCK TABLE '.implode(', ', self::TABLES_DROP_ORDER).' IN ACCESS EXCLUSIVE MODE');
        }

        foreach (self::OPERATIONAL_TABLES as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Migration 017 down refused: {$table} still has rows (safety record or pending change). Export or purge it deliberately first.");
            }
        }
        if (Schema::hasTable('checklist_items') && DB::table('checklist_items')
            ->where(fn ($q) => $q->whereNotIn('item_key', array_column(self::ITEMS, 0))->orWhereNotNull('updated_by'))
            ->exists()) {
            throw new RuntimeException('Migration 017 down refused: the checklist template was customised (new items or edited by a user). Export it deliberately first.');
        }

        $this->dropBlockForeignKey($pg);

        foreach (self::TABLES_DROP_ORDER as $table) {
            Schema::dropIfExists($table);
        }

        // Only the 017 seed: a value a user has changed (updated_by set or another value) belongs to them.
        if (Schema::hasTable('app_settings')) {
            DB::table('app_settings')->where('key', self::SETTING_KEY)->whereNull('updated_by')->whereRaw('CAST(value AS text) = ?', ['false'])->delete();
        }
    }

    /** Provisional checklist template and the decided default; insert-if-missing, never overwrites. */
    public function seed(): void
    {
        $now = now();
        foreach (self::ITEMS as [$key, $label, $critical, $sort]) {
            DB::table('checklist_items')->insertOrIgnore([
                'id' => (string) Str::uuid(), 'item_key' => $key, 'label' => $label, 'critical' => $critical,
                'sort_order' => $sort, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        DB::table('app_settings')->insertOrIgnore(['key' => self::SETTING_KEY, 'value' => json_encode(false), 'updated_at' => $now]);
    }

    /** @return array{0:string,1:string,2:string,3:string,4:string,5:string} uuid, json, timestamp, boolean, false, true */
    private function types(bool $pg): array
    {
        return [
            $pg ? 'uuid' : 'varchar',
            $pg ? 'json' : 'text',
            $pg ? 'timestamp(0) without time zone' : 'datetime',
            $pg ? 'boolean' : 'tinyint(1)',
            $pg ? 'false' : '0',
            $pg ? 'true' : '1',
        ];
    }

    private function createItems(bool $pg): void
    {
        [$uuid, , $ts, $bool, , $true] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE checklist_items (
                id $uuid NOT NULL PRIMARY KEY,
                item_key varchar(40) NOT NULL,
                label varchar(160) NOT NULL,
                critical $bool NOT NULL,
                sort_order smallint NOT NULL,
                is_active $bool NOT NULL DEFAULT $true,
                updated_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT checklist_items_item_key_unique UNIQUE (item_key)
            )
            SQL);
    }

    private function createItemChanges(bool $pg): void
    {
        [$uuid, $json, $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE checklist_item_changes (
                id $uuid NOT NULL PRIMARY KEY,
                item_id $uuid NULL REFERENCES checklist_items (id) ON DELETE RESTRICT,
                kind varchar(12) NOT NULL,
                proposed $json NOT NULL,
                status varchar(12) NOT NULL,
                requested_by $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                requested_at $ts NOT NULL,
                decided_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                decided_at $ts NULL,
                CONSTRAINT checklist_item_changes_kind_check CHECK (kind IN ('create','update','deactivate')),
                CONSTRAINT checklist_item_changes_status_check CHECK (status IN ('pending','confirmed','rejected','cancelled')),
                CONSTRAINT checklist_item_changes_four_eyes_check CHECK (decided_by IS NULL OR decided_by <> requested_by)
            )
            SQL);

        DB::statement("CREATE UNIQUE INDEX uq_cic_pending ON checklist_item_changes (item_id) WHERE status = 'pending'");
    }

    private function createTripChecklists(bool $pg): void
    {
        [$uuid, , $ts, $bool, $false] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE trip_checklists (
                id $uuid NOT NULL PRIMARY KEY,
                trip_id $uuid NOT NULL REFERENCES trips (id) ON DELETE RESTRICT,
                vehicle_id $uuid NOT NULL REFERENCES vehicles (id) ON DELETE RESTRICT,
                submitted_by $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                field_event_id $uuid NULL,
                client_at $ts NOT NULL,
                received_at $ts NOT NULL,
                has_failed_critical $bool NOT NULL DEFAULT $false,
                has_failed_noncritical $bool NOT NULL DEFAULT $false,
                CONSTRAINT trip_checklists_trip_vehicle_unique UNIQUE (trip_id, vehicle_id)
            )
            SQL);

        DB::statement('CREATE INDEX trip_checklists_vehicle_id_received_at_index ON trip_checklists (vehicle_id, received_at)');
    }

    private function createResults(bool $pg): void
    {
        [$uuid, , , $bool] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE trip_checklist_results (
                id $uuid NOT NULL PRIMARY KEY,
                trip_checklist_id $uuid NOT NULL REFERENCES trip_checklists (id) ON DELETE CASCADE,
                item_key varchar(40) NOT NULL,
                label varchar(160) NOT NULL,
                critical $bool NOT NULL,
                ok $bool NOT NULL,
                note text NULL,
                CONSTRAINT trip_checklist_results_item_unique UNIQUE (trip_checklist_id, item_key)
            )
            SQL);
    }

    /** DB 9.3 also lists an index on (trip_id); the UNIQUE (trip_id, crew_member_id) already serves it, so none is added. */
    private function createCheckIns(bool $pg): void
    {
        [$uuid, , $ts, $bool, $false] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE trip_check_ins (
                id $uuid NOT NULL PRIMARY KEY,
                trip_id $uuid NOT NULL REFERENCES trips (id) ON DELETE RESTRICT,
                crew_member_id $uuid NOT NULL REFERENCES crew_members (id) ON DELETE RESTRICT,
                recorded_by $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                on_behalf $bool NOT NULL DEFAULT $false,
                client_at $ts NULL,
                received_at $ts NOT NULL,
                field_event_id $uuid NULL,
                CONSTRAINT trip_check_ins_trip_crew_unique UNIQUE (trip_id, crew_member_id)
            )
            SQL);
    }

    private function createLoadingChecks(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE trip_loading_checks (
                id $uuid NOT NULL PRIMARY KEY,
                trip_id $uuid NOT NULL REFERENCES trips (id) ON DELETE RESTRICT,
                plan_id $uuid NOT NULL REFERENCES distribution_plans (id) ON DELETE RESTRICT,
                result varchar(7) NOT NULL,
                note text NULL,
                checked_by $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                checked_at $ts NOT NULL,
                CONSTRAINT trip_loading_checks_trip_unique UNIQUE (trip_id),
                CONSTRAINT trip_loading_checks_result_check CHECK (result IN ('ok','not_ok'))
            )
            SQL);
    }

    private function addBlockForeignKey(bool $pg): void
    {
        if ($pg) {
            DB::statement('ALTER TABLE vehicle_blocks ADD CONSTRAINT '.self::BLOCK_FK.' FOREIGN KEY (trip_checklist_id) REFERENCES trip_checklists (id) ON DELETE SET NULL');

            return;
        }

        $this->sqliteSetColumnReference('vehicle_blocks', 'trip_checklist_id', 'references "trip_checklists"("id") on delete set null');
    }

    private function dropBlockForeignKey(bool $pg): void
    {
        if (! Schema::hasTable('vehicle_blocks')) {
            return;
        }

        if ($pg) {
            DB::statement('ALTER TABLE vehicle_blocks DROP CONSTRAINT IF EXISTS '.self::BLOCK_FK);

            return;
        }

        $this->sqliteSetColumnReference('vehicle_blocks', 'trip_checklist_id', null);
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
            throw new RuntimeException("Migration 017: cannot find column {$column} in the stored DDL of {$table}.");
        }
        $rebuilt = preg_replace('/^CREATE TABLE "'.preg_quote($table, '/').'"/', 'CREATE TABLE "'.$table.'__rebuild"', $rebuilt, 1, $named);
        if ($named !== 1) {
            throw new RuntimeException("Migration 017: unexpected stored DDL of {$table}.");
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
