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
        'trip_checklists=SI', 'trip_checklist_results=SI', 'trip_check_ins=SI', 'setup_mode_closures=SI',
        -- column-guarded by trigger: no DELETE
        'field_uploads=SIU', 'field_event_reviews=SIU', 'field_assist_sessions=SIU', 'field_devices=SIUD',
        'trip_assignment_history=SIU', 'role_change_requests=SIU', 'role_migration_batches=SIU', 'checklist_item_changes=SIU',
        -- secrets consumed by DELETE, never updated (T-053 pending_credentials: password hash dies with the request)
        'pending_credentials=SID',
        -- owner only: rollback commands and cutover logs run as dms_owner
        'data_migration_log=-', 'migrations=-',
        -- identity: roles and permissions are read by the app, written by the seeder and the cutover (owner)
        'roles=S', 'permissions=S', 'role_permission=S', 'user_role=SIUD', 'user_permission_overrides=SIUD', 'users=SIU', 'departments=SIU',
        'personal_access_tokens=SIUD', 'sessions=SIUD', 'password_reset_tokens=SIUD',
        -- requests
        'distribution_requests=SIU', 'request_items=SIUD', 'request_locations=SIUD', 'request_attachments=SIU',
        'request_types=SIU', 'request_warnings=SIU', 'locations=SIU', 'code_sequences=SIU',
        'customers=SIU', 'employees=SIU',
        -- planning (PlanBuilder::clearStructure and PlanChangeApplier delete draft structure; trips: trigger limits it to draft plans)
        'distribution_plans=SIU', 'shipments=SIUD', 'trips=SIUD', 'trip_jobs=SIUD', 'trip_stops=SIUD', 'trip_crew=SIUD',
        'trip_loading_documents=SIUD', 'trip_loading_lines=SIUD',
        'plan_change_requests=SIU', 'cargo_compatibility_rules=SIU',
        -- fleet and readiness (vehicle_attachments: T-064 document removal, RC-1; crew_leaves: T-065 leave removal; both DELETE the row)
        'vehicles=SIU', 'vehicle_attachments=SIUD', 'vehicle_blocks=SIU', 'crew_members=SIU', 'crew_leaves=SIUD', 'crew_attendance=SIU', 'shifts=SIU',
        'app_settings=SIU', 'trip_readiness_warnings=SIU', 'checklist_items=SIU', 'trip_loading_checks=SIU',
        -- ERP (no DELETE on runs or failures: history; items are append-only)
        'erp_connections=SIU', 'erp_sync_cursors=SIU', 'erp_sync_runs=SIU', 'erp_sync_failures=SIU', 'erp_delivery_updates=SIU',
        -- framework
        'cache=SIUD', 'cache_locks=SIUD', 'jobs=SIUD', 'job_batches=SIUD', 'failed_jobs=SIUD',
        'notifications=SIUD', 'outbox_events=SIU',
        -- security alerts (T-084, migration 030): insert-only for the app; de-duplication is the unique key
        'security_alerts=SI'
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

-- SELECT ... FOR UPDATE needs UPDATE on at least one column. RoleChangeService::lockPrivilegedRoles and the setup-mode
-- closure lock the Super Admin and Manager roles that way (S3 security review RC-2, found by running the suite as dms_app).
-- One harmless column only: the row stays unchangeable for dms_app (name, code, channel, retired_at are not granted).
GRANT UPDATE (updated_at) ON TABLE public.roles TO dms_app;

GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO dms_app;

-- ------------------------------------------------------------------ dms_readonly (ALLOWLIST, column level)
-- Decision by the product owner, 2026-12-14 (T-046 security review F3): only the columns listed here are readable.
-- A table or column that is not listed is CLOSED, so a new table or column is never exposed by default (fail
-- closed, like dms_app). Left out on purpose: names, email and phone of users and crew, requester name/contact,
-- location and request contact/address columns, attachment file_path/original_name, every free-text note, reason
-- and description, erp_snapshot, payloads, secrets, tokens, and the snapshot/session/cache/queue tables.
-- Kept: ids, codes, statuses, quantities, timestamps, foreign keys and other operational fields.
-- To expose a new column, add it here in the same pull request; DbGrantsTest pins the exact result against
-- backend/tests/Fixtures/dms_readonly_columns.txt, so every change is a visible diff.
DO $$
DECLARE
    allowlist text[] := ARRAY[
        'app_settings=key,updated_by,updated_at',
        'audit_logs=id,actor_user_id,action,entity_type,entity_id,created_at',
        'cargo_compatibility_rules=id,class_a,class_b,is_allowed,severity,is_provisional,updated_by,created_at,updated_at',
        'checklist_item_changes=id,item_id,kind,status,requested_by,requested_at,decided_by,decided_at',
        'checklist_items=id,item_key,label,critical,sort_order,is_active,updated_by,created_at,updated_at',
        'code_sequences=prefix,last_value',
        'crew_leaves=id,crew_member_id,from_date,to_date,created_by,created_at,updated_at',
        'crew_members=id,user_id,role,is_active,created_at,updated_at,license_class,license_expires_on',
        'customers=id,code,name,city,region,erp_partner_code,is_active,created_by,updated_by,created_at,updated_at', -- no contact, address or notes
        'departments=id,code,name,is_active,created_at,updated_at',
        'employees=id,employee_no,department_id,position,is_active,created_by,updated_by,created_at,updated_at', -- no name or contact (PII)
        'distribution_plans=id,code,status,version,created_by,submitted_by,submitted_at,approved_by,approved_at,created_at,updated_at',
        'distribution_requests=id,code,request_type_id,requester_user_id,department_id,business_ref_type,business_ref_no,priority,is_emergency,needed_by,status,submitted_at,decided_at,decided_by,created_at,updated_at,requested_priority,validated_by,validated_at,source,entered_by,completed_by,submitted_by,channel,erp_system,erp_doc_type,erp_doc_no,erp_doc_no_display,erp_revision,erp_payload_hash,last_human_edit_at',
        'erp_connections=id,system,auth_type,secret_changed_at,is_active,interval_minutes,updated_by,created_at,updated_at',
        'erp_sync_cursors=system,last_changed_at,last_doc_key,owner_run_id,heartbeat_at,updated_at',
        'erp_sync_failures=id,system,doc_type,doc_no,consecutive_failures,reason_code,first_failed_at,last_failed_at,last_run_id,last_revision,quarantined_at,retried_by,retried_at',
        'erp_sync_run_items=id,run_id,doc_type,doc_no,revision,outcome,reason_code,field_names,distribution_request_id,created_at',
        'erp_sync_runs=id,system,trigger,triggered_by,status,queued_at,started_at,finished_at,heartbeat_at,docs_read,docs_created,docs_updated,docs_skipped,docs_failed,docs_warned,error_code,cursor_before,cursor_after',
        'field_assist_sessions=id,device_id,supervisor_user_id,driver_user_id,issued_at,expires_at,ended_at,driver_confirmed_at,driver_disputed_at,created_at',
        'field_devices=id,device_id,user_id,token_id,last_seen_at,first_seen_at,revoked_at,revoked_by',
        'field_event_discards=id,user_id,client_event_id,trip_id,event_type,client_at,reason_code,received_at,assist_session_id',
        'field_event_reviews=id,field_event_id,needs_review,review_outcome,reviewed_by,reviewed_at,driver_confirmed_at,driver_disputed_at,created_at,updated_at',
        'field_events=id,user_id,client_event_id,trip_id,stop_id,on_behalf_of,on_behalf,type,plan_version,payload_hash,status,code,client_at,received_at,clock_skew_ms,late_after_token_expiry,token_id,device_id,assist_session_id,resend_of_event_id,original_client_at,created_at',
        'field_uploads=id,user_id,client_upload_id,trip_id,stop_id,kind,mime,size_bytes,width,height,sha256,captured_at,received_at,attached_event_id,assist_session_id,created_at',
        'locations=id,code,name,type,city,region,latitude,longitude,time_window_start,time_window_end,is_active,erp_partner_code,company,source,created_via_request_id,migration_key,created_by,updated_by,created_at,updated_at',
        'permissions=id,code,description,created_at,updated_at',
        'plan_change_requests=id,plan_id,shipment_id,trip_id,kind,source,requested_by,requested_at,status,decided_by,decided_at,resulting_plan_version,created_at,updated_at',
        'plan_versions=id,plan_id,version,created_by,created_at',
        'request_approvals=id,distribution_request_id,approver_user_id,action,decided_at',
        'request_attachments=id,distribution_request_id,mime,size_bytes,uploaded_by,created_at,updated_at,purpose',
        'request_items=id,distribution_request_id,line_no,direction,qty,uom,weight_kg,volume_m3,asset_tracking_mode,created_at,updated_at,cargo_class,item_code',
        'request_locations=id,distribution_request_id,seq,role,location_name,lat,lng,created_at,updated_at,time_window_start,time_window_end,location_id',
        'request_types=id,code,name,requires_business_ref,is_active,created_at,updated_at',
        'request_warnings=id,distribution_request_id,code,severity,status,raised_by_run_id,raised_at,acknowledged_by,acknowledged_at,resolved_at',
        'role_change_requests=id,target_user_id,requested_by,add_roles,remove_roles,change_type,requires_confirmation,status,decided_by,decided_at,expires_at,created_at,updated_at',
        'role_migration_batches=id,label,taken_at,taken_by,signed_off_by_manager,signed_off_by_super_admin,signed_off_at,applied_at,status',
        'role_permission=role_id,permission_id',
        'roles=id,code,name,created_at,updated_at,channel,retired_at',
        'security_alerts=id,rule,severity,window_start,subject_type,subject_id,summary,notified,notified_count,created_at', -- T-084: dedupe_key/details can hold an IP (AL-03), so they are not readable
        'shifts=id,code,label,starts_at,ends_at,is_active,created_at,updated_at',
        'shipments=id,code,plan_id,distribution_request_id,seq,planned_qty,actual_qty,status,created_at,updated_at',
        'trip_assignment_history=id,trip_id,crew_member_id,user_id,role,assigned_at,removed_at,removed_in_plan_version',
        'trip_check_ins=id,trip_id,crew_member_id,recorded_by,on_behalf,client_at,received_at,field_event_id',
        'trip_checklist_results=id,trip_checklist_id,item_key,label,critical,ok',
        'trip_checklists=id,trip_id,vehicle_id,submitted_by,field_event_id,client_at,received_at,has_failed_critical,has_failed_noncritical',
        'trip_crew=id,trip_id,crew_member_id,role,created_at,updated_at',
        'trip_jobs=id,trip_id,shipment_id,distribution_request_id,seq,status,completed_at,created_at,updated_at',
        'trip_loading_checks=id,trip_id,plan_id,result,checked_by,checked_at',
        'trip_loading_documents=id,plan_id,trip_code,mime,size_bytes,uploaded_by,created_at,updated_at',
        'trip_loading_lines=id,plan_id,trip_code,request_item_id,location_id,available_qty,stock_source,stock_checked_by,stock_checked_at,loaded_qty,loaded_by,loaded_at,purchase_request_id,created_at,updated_at',
        'trip_readiness_warnings=id,trip_id,resource_type,resource_id,code,document,expires_on,raised_at,resolved_at',
        'trip_stops=id,trip_id,seq,request_location_id,role,label,planned_arrival_at,arrived_at,departed_at,created_at,updated_at',
        'trips=id,code,plan_id,vehicle_id,driver_id,status,trip_date,shift,scheduled_depart_at,planned_arrival_at,planned_return_at,actual_depart_at,actual_return_at,version,loading_location_id,loading_point,loading_at,created_at,updated_at',
        'user_role=user_id,role_id,granted_at,granted_by,role_change_request_id',
        'user_permission_overrides=user_id,permission_id,effect,granted_by,created_at',
        'users=id,email_verified_at,created_at,updated_at,department_id,is_active,is_primary_super_admin',
        'vehicle_attachments=id,vehicle_id,kind,mime,size_bytes,uploaded_by,created_at,updated_at',
        'vehicle_blocks=id,vehicle_id,block_type,starts_at,ends_at,origin,trip_checklist_id,created_by,cleared_at,cleared_by,created_at,updated_at',
        'vehicles=id,plate_no,type,ownership,capacity_weight_kg,capacity_volume_m3,capacity_dims,equipment,eligible_cargo,status,created_at,updated_at,brand,model,year,colour,chassis_no,engine_no,stnk_no,kir_no,stnk_expires_on,kir_expires_on,insurance_expires_on,tax_due_on,fuel_type,km_per_liter,odometer_km,odometer_read_on,required_license_class,home_depot_id,gps_device_id,vendor_name,contract_from,contract_to,updated_by'
    ];
    entry text;
    tbl text;
    col text;
    cols text[];
BEGIN
    FOREACH entry IN ARRAY allowlist LOOP
        tbl := split_part(entry, '=', 1);
        cols := string_to_array(split_part(entry, '=', 2), ',');
        FOREACH col IN ARRAY cols LOOP
            IF NOT EXISTS (
                SELECT 1 FROM pg_attribute a
                WHERE a.attrelid = to_regclass(format('public.%I', tbl)) AND a.attname = col AND a.attnum > 0 AND NOT a.attisdropped
            ) THEN
                RAISE EXCEPTION 'grants.sql: dms_readonly allowlist names unknown column %.%', tbl, col;
            END IF;
        END LOOP;
        EXECUTE format('GRANT SELECT (%s) ON TABLE public.%I TO dms_readonly',
            (SELECT string_agg(format('%I', c), ', ') FROM unnest(cols) c), tbl);
    END LOOP;
END $$;

COMMIT;
