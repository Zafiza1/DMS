-- DMS table grants (T-046, DATABASE-SCHEMA 18.1/18.2, SECURITY-PLAN 8.2, SR-73). PostgreSQL 17.
--
-- Run as dms_owner (or a superuser) AFTER every `php artisan migrate`, in the target database:
--   psql -v ON_ERROR_STOP=1 -X -h HOST -U dms_owner -d DMS_DATABASE -f deploy/db/grants.sql
-- roles.sql must have run before. Idempotent: it resets every grant of dms_app and dms_readonly, then applies the
-- matrix below in one transaction. FAIL CLOSED: a table without an entry aborts the run (a new migration must
-- add its table here, and tests/Feature/Pg/DbGrantsTest checks the list against the live schema).
--
-- Letters: S SELECT, I INSERT, U UPDATE, D DELETE, '-' nothing. Nobody but dms_owner gets TRUNCATE, REFERENCES or
-- TRIGGER. The append-only and immutability triggers of migration 021 are the second line of defence.
--
-- Rollback commands and retention jobs run as dms_owner, not dms_app: `dms:migration-013-rollback`,
-- `dms:migration-015-rollback` and `dms:crew-pii --decrypt` need UPDATE on data_migration_log (and
-- crew_members, locations), which dms_app does not have by design. Start them with the owner credentials
-- (DB_USERNAME / DB_PASSWORD of dms_owner) from the deployment host.

\set ON_ERROR_STOP on
BEGIN;

REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC, dms_app, dms_readonly;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, dms_app, dms_readonly;
ALTER DEFAULT PRIVILEGES FOR ROLE dms_owner IN SCHEMA public REVOKE ALL ON TABLES FROM dms_app, dms_readonly;
ALTER DEFAULT PRIVILEGES FOR ROLE dms_owner IN SCHEMA public REVOKE ALL ON SEQUENCES FROM dms_app, dms_readonly;

-- ------------------------------------------------------------------ dms_app
DO $$
DECLARE
    matrix text[] := ARRAY[
        -- append-only (INSERT and SELECT only): the trail
        'audit_logs=SI', 'plan_versions=SI', 'field_events=SI', 'field_event_discards=SI', 'erp_sync_run_items=SI',
        'request_approvals=SI', 'user_role_snapshots=SI', 'user_status_snapshots=SI', 'role_permission_snapshots=SI',
        'trip_checklists=SI', 'trip_checklist_results=SI', 'trip_check_ins=SI',
        -- column-guarded by trigger: no DELETE
        'field_uploads=SIU', 'field_event_reviews=SIU', 'field_assist_sessions=SIU', 'field_devices=SIU',
        'trip_assignment_history=SIU', 'role_change_requests=SIU', 'role_migration_batches=SIU', 'checklist_item_changes=SIU',
        -- owner only: rollback commands and cutover logs run as dms_owner
        'data_migration_log=-', 'migrations=-',
        -- identity: roles and permissions are read by the app, written by the seeder and the cutover (owner)
        'roles=S', 'permissions=S', 'role_permission=S', 'user_role=SIUD', 'users=SIU', 'departments=SIU',
        'personal_access_tokens=SIUD', 'sessions=SIUD', 'password_reset_tokens=SIUD',
        -- requests
        'distribution_requests=SIU', 'request_items=SIUD', 'request_locations=SIUD', 'request_attachments=SIU',
        'request_types=SIU', 'request_warnings=SIU', 'locations=SIU', 'code_sequences=SIU',
        -- planning (PlanBuilder::clearStructure and PlanChangeApplier delete draft structure; trips: trigger limits it to draft plans)
        'distribution_plans=SIU', 'shipments=SIUD', 'trips=SIUD', 'trip_jobs=SIUD', 'trip_stops=SIUD', 'trip_crew=SIUD',
        'plan_change_requests=SIU', 'cargo_compatibility_rules=SIU',
        -- fleet and readiness
        'vehicles=SIU', 'vehicle_attachments=SIU', 'vehicle_blocks=SIU', 'crew_members=SIU', 'crew_leaves=SIU', 'shifts=SIU',
        'app_settings=SIU', 'trip_readiness_warnings=SIU', 'checklist_items=SIU', 'trip_loading_checks=SIU',
        -- ERP (no DELETE on runs or failures: history; items are append-only)
        'erp_connections=SIU', 'erp_sync_cursors=SIU', 'erp_sync_runs=SIU', 'erp_sync_failures=SIU',
        -- framework
        'cache=SIUD', 'cache_locks=SIUD', 'jobs=SIUD', 'job_batches=SIUD', 'failed_jobs=SIUD',
        'notifications=SIUD', 'outbox_events=SIU'
    ];
    entry text;
    tbl text;
    privs text;
    known text[] := '{}';
    missing text;
BEGIN
    FOREACH entry IN ARRAY matrix LOOP
        tbl := split_part(entry, '=', 1);
        privs := split_part(entry, '=', 2);
        known := known || tbl;
        IF privs = '-' THEN
            CONTINUE;
        END IF;
        IF privs !~ '^S?I?U?D?$' OR privs = '' THEN
            RAISE EXCEPTION 'bad privilege letters for %: %', tbl, privs;
        END IF;
        EXECUTE format('GRANT %s ON TABLE public.%I TO dms_app',
            concat_ws(', ', CASE WHEN privs LIKE '%S%' THEN 'SELECT' END, CASE WHEN privs LIKE '%I%' THEN 'INSERT' END,
                            CASE WHEN privs LIKE '%U%' THEN 'UPDATE' END, CASE WHEN privs LIKE '%D%' THEN 'DELETE' END), tbl);
    END LOOP;

    SELECT string_agg(c.relname, ', ' ORDER BY c.relname) INTO missing
    FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
    WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') AND c.relname <> ALL (known);
    IF missing IS NOT NULL THEN
        RAISE EXCEPTION 'grants.sql: no grant entry for table(s): %. Add them to the matrix.', missing;
    END IF;

    SELECT string_agg(k, ', ') INTO missing FROM unnest(known) k
    WHERE NOT EXISTS (SELECT 1 FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE n.nspname = 'public' AND c.relname = k);
    IF missing IS NOT NULL THEN
        RAISE EXCEPTION 'grants.sql: matrix names unknown table(s): %. Remove or fix them.', missing;
    END IF;
END $$;

GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO dms_app;

-- ------------------------------------------------------------------ dms_readonly (column level, never SELECT *)
DO $$
DECLARE
    -- tables with no reporting access at all
    excluded_tables text[] := ARRAY[
        'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'migrations', 'data_migration_log', 'notifications',
        'outbox_events', 'password_reset_tokens', 'personal_access_tokens', 'sessions',
        'role_permission_snapshots', 'user_role_snapshots', 'user_status_snapshots'
    ];
    -- columns that hold personal data, free text, secrets or storage locations (DB 14, 18.2)
    excluded_columns text[] := ARRAY[
        'users.password', 'users.remember_token',
        'audit_logs.before', 'audit_logs.after', 'audit_logs.ip', 'audit_logs.user_agent',
        'field_events.payload', 'field_uploads.storage_path', 'field_devices.device_name',
        'field_event_discards.reason_text', 'field_event_discards.summary',
        'field_event_reviews.dispute_note', 'field_assist_sessions.dispute_note',
        'erp_connections.secret', 'crew_members.license_no', 'crew_members.id_number', 'crew_members.photo_path',
        'crew_leaves.reason', 'role_change_requests.payload'
    ];
    t record;
    cols text;
BEGIN
    FOR t IN
        SELECT c.relname FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace
        WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p') AND c.relname <> ALL (excluded_tables) ORDER BY c.relname
    LOOP
        SELECT string_agg(format('%I', a.attname), ', ' ORDER BY a.attnum) INTO cols
        FROM pg_attribute a
        WHERE a.attrelid = format('public.%I', t.relname)::regclass AND a.attnum > 0 AND NOT a.attisdropped
          AND (t.relname || '.' || a.attname) <> ALL (excluded_columns);
        IF cols IS NOT NULL THEN
            EXECUTE format('GRANT SELECT (%s) ON TABLE public.%I TO dms_readonly', cols, t.relname);
        END IF;
    END LOOP;
END $$;

COMMIT;
