-- DMS database roles (T-046, DATABASE-SCHEMA 18.1, SECURITY-PLAN 8.2, SR-73). PostgreSQL 17.
--
-- Run ONCE per cluster/database as a superuser, in the target database, BEFORE the migrations:
--   psql -v ON_ERROR_STOP=1 -X -h HOST -U postgres -d DMS_DATABASE -f deploy/db/roles.sql
-- Idempotent. Creates no passwords: set them out of band (ALTER ROLE ... PASSWORD ...) from the secret store.
--
--   dms_owner     owns the database, the schema, every table, trigger function and trigger. Used only by the deploy
--                 pipeline (migrate, retention jobs, rollback commands). Never the running application.
--   dms_app       the application: DML on the tables listed in grants.sql only. Not owner, no DDL, no TRUNCATE, no
--                 TRIGGER privilege, cannot DISABLE TRIGGER, not a member of dms_owner.
--   dms_readonly  reporting: column-level SELECT without personal data and secrets (grants.sql).
--
-- The tables and their grants do not exist yet at this point: grants.sql runs AFTER every migrate (also after later
-- migrations) and fails closed when a table has no entry.

DO $$
DECLARE
    r text;
BEGIN
    FOREACH r IN ARRAY ARRAY['dms_owner', 'dms_app', 'dms_readonly'] LOOP
        IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = r) THEN
            EXECUTE format('CREATE ROLE %I LOGIN', r);
        END IF;
        -- attributes are re-asserted on every run, so a role that was widened by hand is narrowed again
        EXECUTE format('ALTER ROLE %I NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS INHERIT', r);
    END LOOP;

    -- the application can never become the owner
    IF pg_has_role('dms_app', 'dms_owner', 'MEMBER') THEN
        EXECUTE 'REVOKE dms_owner FROM dms_app';
    END IF;
    IF pg_has_role('dms_readonly', 'dms_owner', 'MEMBER') THEN
        EXECUTE 'REVOKE dms_owner FROM dms_readonly';
    END IF;

    EXECUTE format('ALTER DATABASE %I OWNER TO dms_owner', current_database());
    -- PUBLIC may neither connect nor create temp tables (T-046 review F1: a role with TEMP could shadow pg_class in
    -- pg_temp). CONNECT for the three roles, TEMP for the owner only (migrations, retention jobs).
    EXECUTE format('REVOKE ALL ON DATABASE %I FROM PUBLIC', current_database());
    EXECUTE format('REVOKE ALL ON DATABASE %I FROM dms_app, dms_readonly', current_database());
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO dms_owner, dms_app, dms_readonly', current_database());
    EXECUTE format('GRANT TEMPORARY ON DATABASE %I TO dms_owner', current_database());
END $$;

ALTER SCHEMA public OWNER TO dms_owner;
REVOKE CREATE ON SCHEMA public FROM PUBLIC;
REVOKE ALL ON SCHEMA public FROM dms_app, dms_readonly;
GRANT USAGE ON SCHEMA public TO dms_app, dms_readonly;
