<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Migration 018b (T-044, DATABASE-SCHEMA section 8 and 13): field app tables (CR-10, ADR-0006). Schema only.
 *
 * Tables: field_assist_sessions (8.3b), field_events (8.1), field_uploads (8.2), field_event_discards (8.3),
 * field_event_reviews (8.3a), field_devices (8.4), trip_assignment_history (8.6).
 *
 * Engine notes: every table is raw DDL on both engines because the SQLite schema builder cannot emit table
 * CHECKs (they must sit inside CREATE TABLE). The CHECKs are the database-enforced rules of DB 8: do not
 * weaken them. On SQLite uuid is varchar, json is text, timestamps are datetime. The 15 minute assist-session
 * limit is written with interval arithmetic on PostgreSQL and datetime() on SQLite (same rule, both engines).
 * Partial indexes use `WHERE needs_review` on PostgreSQL and `= 1` on SQLite.
 *
 * NOT in this migration (T-046, migration 021): append-only / immutability triggers, TRUNCATE guards and
 * grants. T-046 must cover: field_events and field_event_discards (append-only), field_uploads (only
 * attached_event_id NULL -> value), field_event_reviews (id/field_event_id/created_at immutable, decisions
 * written once), field_assist_sessions (only ended_at, driver_confirmed_at, driver_disputed_at, dispute_note,
 * each NULL -> value). field_devices and trip_assignment_history are mutable by design (revocation, removed_at).
 *
 * Deliberately no FK: field_events.token_id and device_id, field_assist_sessions.device_id (tokens are pruned,
 * events must outlive them), and field_event_discards -> field_events (the discarded event may never have
 * reached the server). RESTRICT everywhere except field_devices.user_id and trip_assignment_history.trip_id
 * (CASCADE, as the schema doc says).
 *
 * ROLLBACK: down() stops, and changes nothing, when any of the tables has rows: they are the event log and its
 * audit trail, so dropping them is a deliberate manual step, never a side effect of a rollback.
 */
return new class extends Migration
{
    private const TABLES_DROP_ORDER = [
        'field_event_reviews', 'field_uploads', 'field_event_discards', 'field_events',
        'field_assist_sessions', 'field_devices', 'trip_assignment_history',
    ];

    public function up(): void
    {
        $pg = DB::getDriverName() === 'pgsql';

        $this->createAssistSessions($pg);
        $this->createEvents($pg);
        $this->createUploads($pg);
        $this->createDiscards($pg);
        $this->createReviews($pg);
        $this->createDevices($pg);
        $this->createAssignmentHistory($pg);
    }

    public function down(): void
    {
        // PostgreSQL: ACCESS EXCLUSIVE blocks every concurrent reader and writer (INSERT included) until this
        // transaction ends, so no row can slip in between the emptiness check and the drop. SHARE would also
        // block INSERT but must be upgraded by DROP TABLE (deadlock risk with another SHARE holder). Laravel runs
        // migrations in a transaction on PostgreSQL, so the lock lasts until the drop commits.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('LOCK TABLE '.implode(', ', self::TABLES_DROP_ORDER).' IN ACCESS EXCLUSIVE MODE');
        }

        foreach (self::TABLES_DROP_ORDER as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                throw new RuntimeException("Migration 018b down refused: {$table} still has rows (field event log and its audit trail). Export or purge it deliberately first.");
            }
        }

        foreach (self::TABLES_DROP_ORDER as $table) {
            Schema::dropIfExists($table);
        }
    }

    /** @return array{0:string,1:string,2:string,3:string,4:string} uuid, json, timestamp, boolean, boolean-true types */
    private function types(bool $pg): array
    {
        return [
            $pg ? 'uuid' : 'varchar',
            $pg ? 'json' : 'text',
            $pg ? 'timestamp(0) without time zone' : 'datetime',
            $pg ? 'boolean' : 'tinyint(1)',
            $pg ? 'true' : '1',
        ];
    }

    private function createAssistSessions(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);
        $limit = $pg ? "issued_at + interval '15 minutes'" : "datetime(issued_at, '+15 minutes')";

        DB::statement(<<<SQL
            CREATE TABLE field_assist_sessions (
                id $uuid NOT NULL PRIMARY KEY,
                device_id $uuid NOT NULL,
                supervisor_user_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                driver_user_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                issued_at $ts NOT NULL,
                expires_at $ts NOT NULL,
                ended_at $ts NULL,
                driver_confirmed_at $ts NULL,
                driver_disputed_at $ts NULL,
                dispute_note varchar(255) NULL,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT field_assist_sessions_not_self_check CHECK (supervisor_user_id <> driver_user_id),
                CONSTRAINT field_assist_sessions_ttl_check CHECK (expires_at > issued_at AND expires_at <= $limit),
                CONSTRAINT field_assist_sessions_confirm_or_dispute_check CHECK (driver_confirmed_at IS NULL OR driver_disputed_at IS NULL),
                CONSTRAINT field_assist_sessions_ended_after_issued_check CHECK (ended_at IS NULL OR ended_at >= issued_at),
                CONSTRAINT field_assist_sessions_confirmed_after_issued_check CHECK (driver_confirmed_at IS NULL OR driver_confirmed_at >= issued_at),
                CONSTRAINT field_assist_sessions_disputed_after_issued_check CHECK (driver_disputed_at IS NULL OR driver_disputed_at >= issued_at)
            )
            SQL);

        DB::statement('CREATE INDEX field_assist_sessions_driver_user_id_issued_at_index ON field_assist_sessions (driver_user_id, issued_at)');
        DB::statement('CREATE INDEX field_assist_sessions_supervisor_user_id_issued_at_index ON field_assist_sessions (supervisor_user_id, issued_at)');
        DB::statement('CREATE INDEX field_assist_sessions_device_id_index ON field_assist_sessions (device_id)');
    }

    private function createEvents(bool $pg): void
    {
        [$uuid, $json, $ts, $bool] = $this->types($pg);
        $false = $pg ? 'false' : '0';

        DB::statement(<<<SQL
            CREATE TABLE field_events (
                id $uuid NOT NULL PRIMARY KEY,
                user_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                client_event_id $uuid NOT NULL,
                trip_id $uuid NOT NULL REFERENCES trips (id) ON DELETE RESTRICT,
                stop_id $uuid NULL REFERENCES trip_stops (id) ON DELETE RESTRICT,
                on_behalf_of $uuid NULL REFERENCES crew_members (id) ON DELETE RESTRICT,
                on_behalf $bool NOT NULL DEFAULT $false,
                type varchar(20) NOT NULL,
                plan_version integer NOT NULL,
                payload $json NOT NULL,
                payload_hash char(64) NOT NULL,
                status varchar(10) NOT NULL,
                code varchar(40) NULL,
                message varchar(255) NULL,
                client_at $ts NOT NULL,
                received_at $ts NOT NULL,
                clock_skew_ms integer NULL,
                late_after_token_expiry $bool NOT NULL DEFAULT $false,
                token_id bigint NULL,
                device_id $uuid NULL,
                assist_session_id $uuid NULL REFERENCES field_assist_sessions (id) ON DELETE RESTRICT,
                resend_of_event_id $uuid NULL REFERENCES field_events (id) ON DELETE RESTRICT,
                original_client_at $ts NULL,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT field_events_user_client_event_unique UNIQUE (user_id, client_event_id),
                CONSTRAINT field_events_type_check CHECK (type IN ('checkin','checklist.submit','trip.start','stop.arrive','stop.complete','stop.depart','evidence.attach','trip.finish')),
                CONSTRAINT field_events_status_check CHECK (status IN ('accepted','rejected','blocked')),
                CONSTRAINT field_events_on_behalf_check CHECK (on_behalf = (on_behalf_of IS NOT NULL)),
                CONSTRAINT field_events_code_check CHECK (status = 'accepted' OR code IS NOT NULL)
            )
            SQL);

        DB::statement('CREATE INDEX field_events_trip_id_received_at_index ON field_events (trip_id, received_at)');
        DB::statement('CREATE INDEX field_events_trip_id_status_index ON field_events (trip_id, status)');
        DB::statement('CREATE INDEX field_events_user_id_received_at_index ON field_events (user_id, received_at)');
    }

    private function createUploads(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE field_uploads (
                id $uuid NOT NULL PRIMARY KEY,
                user_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                client_upload_id $uuid NOT NULL,
                trip_id $uuid NOT NULL REFERENCES trips (id) ON DELETE RESTRICT,
                stop_id $uuid NOT NULL REFERENCES trip_stops (id) ON DELETE RESTRICT,
                kind varchar(10) NOT NULL,
                storage_path varchar(500) NOT NULL,
                mime varchar(40) NOT NULL,
                size_bytes integer NOT NULL,
                width integer NOT NULL,
                height integer NOT NULL,
                sha256 char(64) NOT NULL,
                captured_at $ts NULL,
                received_at $ts NOT NULL,
                attached_event_id $uuid NULL REFERENCES field_events (id) ON DELETE RESTRICT,
                assist_session_id $uuid NULL REFERENCES field_assist_sessions (id) ON DELETE RESTRICT,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT field_uploads_user_client_upload_unique UNIQUE (user_id, client_upload_id),
                CONSTRAINT field_uploads_kind_check CHECK (kind IN ('photo','signature')),
                CONSTRAINT field_uploads_mime_check CHECK (mime IN ('image/jpeg','image/png','image/webp')),
                CONSTRAINT field_uploads_size_check CHECK (size_bytes > 0),
                CONSTRAINT field_uploads_dimensions_check CHECK (width > 0 AND height > 0)
            )
            SQL);

        DB::statement("CREATE UNIQUE INDEX uq_fu_signature ON field_uploads (stop_id) WHERE kind = 'signature'");
        DB::statement('CREATE UNIQUE INDEX uq_field_uploads_storage_path ON field_uploads (storage_path)');
        DB::statement('CREATE INDEX field_uploads_trip_id_stop_id_index ON field_uploads (trip_id, stop_id)');
    }

    private function createDiscards(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE field_event_discards (
                id $uuid NOT NULL PRIMARY KEY,
                user_id $uuid NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                client_event_id $uuid NOT NULL,
                trip_id $uuid NOT NULL REFERENCES trips (id) ON DELETE RESTRICT,
                event_type varchar(20) NOT NULL,
                client_at $ts NOT NULL,
                reason_code varchar(30) NOT NULL,
                reason_text varchar(255) NULL,
                summary varchar(255) NOT NULL,
                received_at $ts NOT NULL,
                assist_session_id $uuid NULL REFERENCES field_assist_sessions (id) ON DELETE RESTRICT,
                CONSTRAINT field_event_discards_user_client_event_unique UNIQUE (user_id, client_event_id),
                CONSTRAINT field_event_discards_reason_code_check CHECK (reason_code IN ('SALAH_INPUT','TIDAK_JADI','SUDAH_DITANGANI_SUPERVISOR','LAINNYA','WIPED_WITH_UNSENT'))
            )
            SQL);

        DB::statement('CREATE INDEX field_event_discards_trip_id_received_at_index ON field_event_discards (trip_id, received_at)');
    }

    private function createReviews(bool $pg): void
    {
        [$uuid, , $ts, $bool, $true] = $this->types($pg);
        $queue = $pg ? 'needs_review' : 'needs_review = 1';

        DB::statement(<<<SQL
            CREATE TABLE field_event_reviews (
                id $uuid NOT NULL PRIMARY KEY,
                field_event_id $uuid NOT NULL REFERENCES field_events (id) ON DELETE RESTRICT,
                needs_review $bool NOT NULL DEFAULT $true,
                review_outcome varchar(12) NULL,
                reviewed_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                reviewed_at $ts NULL,
                driver_confirmed_at $ts NULL,
                driver_disputed_at $ts NULL,
                dispute_note varchar(255) NULL,
                created_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at $ts NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT field_event_reviews_field_event_unique UNIQUE (field_event_id),
                CONSTRAINT field_event_reviews_outcome_check CHECK (review_outcome IS NULL OR review_outcome IN ('confirmed','dismissed','escalated')),
                CONSTRAINT field_event_reviews_reviewer_pair_check CHECK ((reviewed_by IS NULL) = (reviewed_at IS NULL)),
                CONSTRAINT field_event_reviews_outcome_reviewer_check CHECK (review_outcome IS NULL OR reviewed_by IS NOT NULL),
                CONSTRAINT field_event_reviews_confirm_or_dispute_check CHECK (driver_confirmed_at IS NULL OR driver_disputed_at IS NULL)
            )
            SQL);

        DB::statement("CREATE INDEX field_event_reviews_needs_review_index ON field_event_reviews (needs_review) WHERE $queue");
    }

    private function createDevices(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE field_devices (
                id $uuid NOT NULL PRIMARY KEY,
                device_id $uuid NOT NULL,
                user_id $uuid NOT NULL REFERENCES users (id) ON DELETE CASCADE,
                device_name varchar(120) NULL,
                token_id bigint NULL,
                last_seen_at $ts NOT NULL,
                first_seen_at $ts NOT NULL,
                revoked_at $ts NULL,
                revoked_by $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                revoke_reason varchar(120) NULL,
                CONSTRAINT field_devices_user_device_unique UNIQUE (user_id, device_id)
            )
            SQL);

        DB::statement('CREATE INDEX field_devices_device_id_index ON field_devices (device_id)');
    }

    private function createAssignmentHistory(bool $pg): void
    {
        [$uuid, , $ts] = $this->types($pg);

        DB::statement(<<<SQL
            CREATE TABLE trip_assignment_history (
                id $uuid NOT NULL PRIMARY KEY,
                trip_id $uuid NOT NULL REFERENCES trips (id) ON DELETE CASCADE,
                crew_member_id $uuid NOT NULL REFERENCES crew_members (id) ON DELETE RESTRICT,
                user_id $uuid NULL REFERENCES users (id) ON DELETE RESTRICT,
                role varchar(10) NOT NULL,
                assigned_at $ts NOT NULL,
                removed_at $ts NULL,
                removed_in_plan_version integer NULL
            )
            SQL);

        DB::statement('CREATE INDEX trip_assignment_history_user_id_trip_id_index ON trip_assignment_history (user_id, trip_id)');
    }
};
