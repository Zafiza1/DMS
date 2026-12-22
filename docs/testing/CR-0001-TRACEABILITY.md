# CR-0001 Traceability (T-090): CR-0001 Gherkin, SECURITY-PLAN 5.3 / 11 and the RBAC matrix to backend tests

Pattern: `docs/testing/T-034-TRACEABILITY.md`. Status: **Covered** = proven by an existing test; **Added** = new in T-090; **Gap** = not provable here (reason and owner in section 6).
Sources: `docs/requirements/CR-0001-management-review-2026-12.md` (v0.3.1: Gherkin of CR-01..CR-14 and section 3b), `docs/security/SECURITY-PLAN.md` 5.3 (SOD-01..18) and 11 (ST-xx), `docs/approvals/APR-0018.md` (per-user permission overrides).
File prefix `backend/tests/Feature/` is omitted; frontend and E2E files are named in full.

New in T-090 (all under `Rbac/`): `PermissionOverrideRouteTest` (4 tests), `AssistIssueRouteTest` (2), `PendingRouteGapsTest` (1, incomplete by design, F-090-01); `MultiRoleSodTest::test_downtime_follows_the_supervisor_role_for_multi_role_users` replaces the `markTestIncomplete` placeholder left by T-064.

Abbreviations: RRM = Rbac/RouteRbacMatrixTest, FRM = Rbac/FieldRouteRbacMatrixTest, TAM = Rbac/TokenAbilityMatrixTest, MRS = Rbac/MultiRoleSodTest, RCT = Rbac/RbacCatalogueTest, POR = Rbac/PermissionOverrideRouteTest, AIR = Rbac/AssistIssueRouteTest, PRG = Rbac/PendingRouteGapsTest, PRM = Planning/PlanningRbacMatrixTest, RV = RequestValidationSodTest, RI = RequestIntakeTest, ESS = Erp/ErpSyncServiceTest, EEP = Erp/ErpEndpointsTest, ER = Fleet/EligibilityRulesTest, EOA = Fleet/EligibilityOnApproveTest, SG = Readiness/StartGateTest, FSG = Field/Events/FieldStartGateTest, FEB = Field/Events/FieldEventBatchTest, FTS = Field/Events/FieldTripScopeTest, CA = CylinderAllocationTest, CE = ConstraintEngineTest, TDC = ThreeDimensionCapacityTest. A test named without `test_` prefix in the SECURITY-PLAN is matched to the method with that prefix.

## 1. RBAC route matrix: does it cover every route?

| # | Claim | Evidence | Status |
|---|---|---|---|
| R1 | Every registered route has a matrix row; nothing is unlisted (office, field, and routes outside `api/v1`) | RRM::test_every_route_has_a_matrix_row compares `Route::getRoutes()` (every prefix, every method except HEAD/OPTIONS) with `RbacMatrix::routes()` (111 office rows) + `fieldRoutes()` (11 rows) + `IGNORED_ROUTES` (8 keys: `GET /`, `/up`, `/storage/{path}` x2, `/sanctum/csrf-cookie`, dev-only `/_boost/browser-logs`, and the two `field-assist` token routes covered by Field/Assist/FieldAssistTest). 127 route objects are registered | Covered |
| R2 | No stale row | RRM::test_no_matrix_row_names_a_route_that_does_not_exist | Covered |
| R3 | Row kind agrees with the route middleware | RRM::test_row_kind_agrees_with_the_route_middleware | Covered |
| R4 | Per principal (6 active roles, 7 retired roles, 3 deactivated users, anonymous): allowed roles reach the action, others 403, anonymous 401 | RRM::test_every_principal_gets_the_documented_status (one case per row and case); planning group with exact success statuses: PRM::test_every_principal_gets_the_expected_status | Covered |
| R5 | Field routes per field role and web roles | FRM::test_field_route_per_principal | Covered |
| R6 | Token abilities: `field`, `*`, expired, expiry-less, revoked tokens on every office route; web token on `/field/*` | TAM::test_a_token_without_exactly_web_is_403_on_every_office_route, test_a_field_token_gets_the_same_403_for_an_existing_and_an_unknown_id, test_expired_expiryless_and_revoked_tokens_are_401_on_every_kind_of_route, test_a_web_token_passes_the_ability_check_on_every_office_any_route; Admin/RoleRemovedTokenTest::test_every_authenticated_office_route_carries_abilities_web | Covered |
| R7 | Object scope: unknown id is 404 for an allowed caller, never 403/500 | RRM::test_unknown_id_is_404_for_an_allowed_caller; FTS::test_a_user_sees_only_own_trips | Covered |
| R8 | `must_change_password` blocks every office route except the exempt ones | RRM::test_must_change_password_blocks_every_office_route_except_the_exempt_routes | Covered |
| R9 | Warehouse, Surat Jalan, POD, void routes absent (deny by absence) | RRM::test_warehouse_and_void_routes_are_absent | Covered |
| R10 | Current six-role model: seeder equals the matrix; retired roles hold nothing | RCT::test_seeder_equals_matrix, test_six_active_roles_with_channels, test_seven_retired_roles_are_marked_and_admin_is_never_reused, test_retired_roles_have_no_permissions, test_a_user_holding_a_retired_role_has_no_role_and_no_permission | Covered |
| R11 | Per-user overrides (APR-0018) at route level: a grant opens a route, a revoke closes one, on a token issued before the override, no spill to other routes or users | Before T-090 only the model level was tested (Admin/UserPermissionTest::test_create_with_a_custom_list_stores_overrides_and_enforces_them reads `hasPermission`). POR::test_a_grant_opens_a_route_the_role_defaults_keep_closed_and_only_that_route, test_a_revoke_closes_a_route_the_role_normally_reaches, test_revoking_one_permission_leaves_the_other_routes_of_the_role_open, test_an_override_on_one_user_does_not_leak_to_another_user_of_the_same_role | Added |
| R12 | Overrides: channel limits, audit, applies at once, primary Super Admin locked | Admin/UserPermissionTest::test_a_field_code_cannot_go_to_a_web_role_nor_a_web_code_to_a_field_role, test_permission_change_applies_at_once_and_is_audited, test_permission_change_needs_admin_roles_and_never_on_oneself, test_primary_super_admin_holds_every_web_permission_and_is_locked, test_a_confirmed_role_change_resets_the_overrides | Covered |
| R13 | SECURITY-PLAN 5.1 routes that are not built: `GET /trips/{id}`, `POST /trips/{id}/dispatch-check`, `/depart`, `/return`, `GET /audit-logs`, `GET /reports/kpis/definitions` | `RbacMatrix::pending()`; RRM::test_a_pending_row_is_promoted_as_soon_as_its_route_exists forces promotion when they land; PRG::test_f_090_01_planned_routes_that_do_not_exist_yet stays incomplete with the finding id | **Gap** F-090-01 (routes not built; not an app bug) |

## 2. CR-0001 Gherkin

### CR-01 ERP intake

| # | Scenario / row | Tests | Status |
|---|---|---|---|
| E1 | SO-1001 syncs twice: one request (erp, DLV, `in_review`); log 1 created then 1 skipped | ESS::test_creates_in_review, test_rerun_is_idempotent, test_run_counts_status_and_cursor, test_duplicate_and_unmapped_are_skipped_with_reason | Covered |
| E2 | Outline: `in_review` + rev 2 updates to rev 2 | ESS::test_revision_rules | Covered |
| E3 | Outline: `planned` + rev 2 unchanged, warning raised | ESS::test_stale_and_terminal_and_after_validation; Erp/ErpFollowUpTest::test_f5_admin_gets_an_in_app_notification_once_per_new_revision | Covered |
| E4 | Outline: `in_review` + rev 1 skipped | ESS::test_revision_rules, test_stale_and_terminal_and_after_validation | Covered |
| E5 | One bad document does not stop the run, logged failed with reason | ESS::test_one_failure_does_not_stop_run, test_failed_document_holds_the_cursor_until_quarantine; Erp/ErpRunLogTest::test_log_holds_no_payload_and_only_closed_texts | Covered |
| E6 | Incomplete ERP document: `draft` with warning, absent from the Distribution queue | ESS::test_incomplete_becomes_draft_with_warnings, test_draft_completed_by_new_revision_moves_to_in_review; Erp/ErpMapperTest::test_request_draft_marks_missing_fields_and_never_sets_priority; RV::test_the_queue_shows_in_review_and_never_drafts | Covered |
| E7 | ERP down: run logged failed with reason, banner shown | ESS::test_erp_down_fails_the_run_without_touching_anything; EEP::test_status_banner_shape, test_status_banner_for_quarantine_and_silence | Covered |
| E8 | ... and Admin can still create manual requests, Supervisors can still plan | No single test runs a failed sync and then creates a request and a plan (the paths share no code) | **Gap** F-090-02 |

### CR-02 Manual intake and separation of duties

| # | Scenario / row | Tests | Status |
|---|---|---|---|
| M1 | Admin records a phoned-in request, submits: `in_review`, in the queue | RI::test_admin_creates_a_manual_draft_with_server_side_provenance, test_admin_submit_goes_to_in_review; RequestQueueTest | Covered |
| M2 | Text "Dientry oleh Rina atas permintaan Budi (Sales) via telepon" | API fields: RI::test_admin_creates_a_manual_draft_with_server_side_provenance; text composed in the frontend (`frontend/src/pages/RequestModel.test.js`) | Covered (API + frontend unit) |
| M3 | Enterer who also holds Supervisor cannot validate; "Anda tidak dapat memvalidasi request yang Anda entry sendiri" | RV::test_enterer_cannot_validate; MRS::test_dist_admin_plus_supervisor_cannot_validate_a_request_they_entered | Covered |
| M4 | Outline: dist_admin create and submit 201 | RI::test_only_admin_distribusi_enters_requests, test_admin_submit_goes_to_in_review; RRM row `POST /requests` | Covered |
| M5 | Outline: dist_admin validate 403 | RV::test_only_validators_validate; RRM row `POST /requests/{distributionRequest}/validate` | Covered |
| M6 | Outline: supervisor create 403, super_admin create 403 | RI::test_only_admin_distribusi_enters_requests; RRM row `POST /requests` (every role except dist_admin 403) | Covered |
| M7 | Outline: supervisor and manager validate an ERP request 200 | RV::test_other_validator_ok_on_system_request, test_other_validator_ok_on_a_manual_request; RRM validate row | Covered |
| M8 | Outline: super_admin validate 403 | RRM validate row; RCT::test_super_admin_has_no_operational_permission | Covered |
| M9 | Outline: supervisor and super_admin approve a plan 403 | PRM (approve pending plan x every principal); RRM row `POST /plans/{plan}/approve` (manager only) | Covered |
| M10 | Outline: manager approves a plan they did not build or submit 200 | PRM; PlanLifecycleTest::test_only_a_manager_other_than_builder_and_submitter_approves; MRS::test_supervisor_plus_manager_approves_only_plans_they_neither_built_nor_submitted | Covered |
| M11 | Completing an ERP draft counts as entering it; "...yang Anda lengkapi sendiri" | RV::test_completer_of_erp_draft_cannot_validate, test_an_earlier_completer_stays_refused_after_another_admin_edits_and_submits; MRS::test_dist_admin_plus_supervisor_is_refused_on_requests_they_entered_completed_or_submitted | Covered |
| M12 | Memo request without evidence refused; "Lampirkan memo sebagai bukti" | RI::test_evidence_required_for_memo_and_email; RequestAttachmentTest::test_pdf_is_stored_as_evidence_and_unlocks_submit_of_a_memo | Covered |

### CR-03 Schedule board

| # | Scenario | Tests | Status |
|---|---|---|---|
| B1 | Approved DP-001 solid, draft DP-002 tentative, amber clash marker linking both plans | Fleet/ScheduleBoardTest::test_rows_and_entries, test_tentative_draft, test_clash_severity, test_same_result_as_validator; Pg/ScheduleBoardPgTest | Covered (API); marker rendering **Gap** F-090-06 |
| B2 | FR-024b visible to all four web roles, read only | ScheduleBoardTest::test_all_four_web_roles_read_and_field_roles_are_refused; RRM row | Covered |

### CR-08 Readiness

| # | Scenario / row | Tests | Status |
|---|---|---|---|
| D1 | Expired KIR blocks assignment, plan cannot be submitted | ER::test_vehicle_documents_expired_before_the_trip_date_is_an_error_per_document; EOA::test_validate_and_submit_refuse_each_ineligible_resource | Covered |
| D2 | Boundary outline 2026-12-13: error | ER::test_vehicle_documents_expired_before_the_trip_date_is_an_error_per_document | Covered |
| D3 | Boundary outline 2026-12-14: warning (valid through the expiry date) | ER::test_document_valid_through_its_expiry_date_inclusive | Covered |
| D4 | Boundary outline 2027-01-13 warning, 2027-01-14 no message | ER::test_expiring_within_the_warning_window_is_a_warning_and_beyond_it_is_clean | Covered |
| D5 | Document expires after approval: daily re-check warns Supervisors, driver cannot start | Readiness/ReadinessRecheckJobTest::test_writes_warning_once, test_notifies_manager, test_only_approved_future_not_started_trips_are_rechecked, test_job_is_scheduled_daily; SG::test_blocked_vehicle; EOA::test_approve_rechecks_eligibility_at_that_moment | Covered |
| D6 | Trip cannot start until crew is ready; "Kernet Joko belum check-in" | SG::test_crew_not_checked_in; FSG::test_gate_reasons_come_back_as_codes; text in `backend/lang/id/errors.php` (`CREW_NOT_CHECKED_IN`); ErrorCatalogueTest | Covered |

### CR-10 Field app

| # | Scenario | Tests | Status |
|---|---|---|---|
| F1 | Offline events replay exactly once, 0 unsent | FEB::test_idempotent_replay, test_order_preserved, test_event_id_reused; `frontend/src/field/queue.test.js`; `frontend/e2e/field/field-pwa.spec.js` | Covered |
| F2 | Helper cannot start: refused, "Hanya supir yang dapat memulai perjalanan" | FSG::test_helper_cannot_start, test_helper_cannot_finish; SG::test_helper_cannot_start. The batch API reports a per-event `rejected` with `ONLY_DRIVER_CAN_START` (ADR-0004: events are items), not an HTTP 403 as the scenario words it | Covered; wording differs, F-090-03 |
| F3 | Driver sees only own trips; another driver's trip is 404 | FTS::test_a_user_sees_only_own_trips; FRM::test_field_route_per_principal | Covered |

### CR-12 Priorities and urgent reason

| # | Scenario / row | Tests | Status |
|---|---|---|---|
| U1 | Urgent asks why: field required, empty refused | RI::test_urgent_needs_reason; Pg/RequestIntakePgTest::test_urgent_reason_length_check; `frontend/src/pages/RequestModel.test.js` | Covered |
| U2 | Length outline: 9 chars, 10 spaces, 501 chars refused | RI::test_urgent_needs_reason (`   123456789   `, spaces, `str_repeat('a', 501)` gives URGENT_REASON_TOO_LONG) | Covered |
| U3 | Length outline: exactly 10 chars accepted | RI::test_urgent_needs_reason accepts 19 and 500 characters; the exact 10 is not asserted over HTTP | **Gap** F-090-05 |
| U4 | Supervisor raises priority to urgent on validation without a reason: URGENT_REASON_REQUIRED | RV::test_urgent_operational_priority_needs_a_reason_here_too, test_the_admins_own_urgent_reason_carries_over_to_the_operational_priority | Covered |
| U5 | ERP never creates urgent (ST-33) | Erp/ErpPriorityTest::test_erp_cannot_set_urgent | Covered |

### CR-13 Weight only (superseded in part by CR-0002 and T-091)

| # | Scenario / row | Tests | Status |
|---|---|---|---|
| W1 | Load 4000 kg on a 4000 kg vehicle: no capacity error | TDC::test_boundary_equal_ok; CE::test_overweight_trip_is_blocked | Covered |
| W2 | Load 4001 kg: CAPACITY_EXCEEDED | TDC::test_over_weight; CE::test_overweight_trip_is_blocked | Covered |
| W3 | Volume is not read | Withdrawn by CR-0002 / T-091: volume and deck area are checked again (TDC::test_over_volume, test_over_area) | Covered (superseded) |

### CR-14 Cylinders

| # | Scenario | Tests | Status |
|---|---|---|---|
| C1 | Split 10 cylinders 7 / 3, no QTY_MISMATCH | CA::test_moves_n_cylinders_between_trips; `frontend/src/components/plan/cylinderModel.test.js`; `frontend/e2e/plans/cylinders-readiness.spec.js` | Covered |
| C2 | Cannot move more than remains: "Sisa hanya 2 tabung" | CA::test_move_larger_than_remaining_is_refused; `cylinderModel.test.js` (text) | Covered |
| C3 | 5000 tabung: count with "move N" input, at most 50 cards | `frontend/src/components/plan/cylinderModel.test.js`, `OrderPool.test.jsx` (the API takes a count) | Covered (frontend unit) |

## 3. CR-0001 section 3b capability matrix and role model

| # | Capability row | Tests | Status |
|---|---|---|---|
| K1 | Users, roles, settings, ERP connection and credentials: Super Admin | RRM rows `admin/*` and `integrations/erp/connection*`; Erp/ErpSecretTest::test_only_the_super_admin_reaches_the_connection | Covered |
| K2 | Enter, edit draft, submit manual request, complete ERP draft: Admin | RRM rows `POST /requests` and edit/submit; RI::test_only_the_enterer_edits_a_manual_request | Covered |
| K3 | Validate, return, reject a request: Manager, Supervisor | RRM validate/return/reject rows; RV::test_only_validators_validate | Covered |
| K4 | Build, validate, submit a plan; assign: Manager, Supervisor | RRM / PRM plan rows, trip assign | Covered |
| K5 | Approve, decide change, cargo rules: Manager | PRM; CargoRuleHseGateTest | Covered |
| K6 | Vehicle and crew master: SA and SV manage, Manager and Admin view | RRM rows `GET/POST /vehicles` and crew rows | Covered |
| K7 | Clear downtime, record loading check: Supervisor | Rbac/DowntimePermissionTest; Fleet/DowntimeTest::test_create_refused, test_clear_refused; MRS::test_downtime_follows_the_supervisor_role_for_multi_role_users | Covered + Added |
| K8 | Location master: SA, SV; Admin adds from the request form | RRM location rows; LocationApiTest | Covered |
| K9 | ERP "Sync now": Manager, Admin; log: all four | RRM rows `POST /integrations/erp/sync` and `GET sync-runs`; EEP::test_sync_now_roles | Covered |
| K10 | View requests, plans, fleet, schedule board: all four web roles | RRM view rows; ScheduleBoardTest::test_all_four_web_roles_read_and_field_roles_are_refused | Covered |
| K11 | KPI, audit log, manual-intake control: SA, Manager | RRM `GET /reports/kpis`; Monitoring/KpiReportTest; `GET /audit-logs` is not built | Covered (KPI); **Gap** F-090-01 (audit log) |
| K12 | Reconciliation, POD: later phase | RRM::test_warehouse_and_void_routes_are_absent | Covered |
| K13 | Multi-role users checked per record | MRS (11 tests) | Covered |
| K14 | Role migration, cutover, rollback | RoleCutoverTest, RoleCutoverSignoffTest, RoleCutoverRollbackTest::test_dist_admin_granted_after_cutover_has_no_rights, Pg/T060CutoverPgTest | Covered |

## 4. SECURITY-PLAN 5.3 separation of duties

| # | Rule | Tests | Status |
|---|---|---|---|
| SOD-01 | Enterer cannot validate/return/reject | RV::test_enterer_cannot_validate, test_the_enterer_stays_refused_with_the_entry_code_across_revision_cycles; MRS | Covered |
| SOD-02 | Completer/submitter of an ERP draft cannot validate | RV::test_completer_of_erp_draft_cannot_validate, test_submitter_cannot_validate, test_an_evidence_uploader_of_an_erp_draft_cannot_validate_it, test_other_validator_ok_on_system_request | Covered |
| SOD-03 | Plan approve/reject: not creator, submitter, editor; no Super Admin override | PlanLifecycleTest::test_a_manager_who_edited_the_plan_cannot_approve_it; PlanAuditTest::test_new_plan_action_counts_as_editor; PRM (super_admin approve 403); MRS::test_supervisor_plus_manager_who_assigned_a_trip_cannot_approve_that_plan | Covered |
| SOD-04 | Plan change decided by a Manager other than the requester; `strict_plan_change_sod` pair | PlanChangeTest (requester refused, strict setting on and off, lines 169-200); MRS::test_supervisor_plus_manager_cannot_decide_a_plan_change_they_requested | Covered |
| SOD-05 | Loading check by a Supervisor who did not create/edit/submit | Readiness/LoadingCheckSodTest (builder_refused, trip_assigner_refused, other_supervisor_ok, manager_refused, supervisor_plus_manager_who_approved_the_plan_is_refused); MRS | Covered |
| SOD-06 | Nobody changes their own roles/credentials | Admin/RoleAdminTest::test_own_role_refused, test_own_password_via_admin_refused, test_target_cannot_confirm | Covered |
| SOD-07 | Four-eyes for Super Admin/Manager grants and credentials | RoleAdminTest::test_privileged_grant_pending_until_second_confirms, test_same_user_cannot_confirm, test_stale_change_rejected, test_credential_change_of_manager_needs_confirmation, test_manager_can_confirm, test_manager_cannot_confirm_own_change, test_expiry_command_expires_old_pending_changes, test_confirm_twice_applies_once | Covered |
| SOD-08 | Two Super Admins and two Managers; setup mode | RoleAdminTest::test_cannot_remove_second_to_last_manager, test_cannot_deactivate_second_to_last_super_admin, test_setup_mode_gives_a_warning_not_a_409; Admin/SetupModeTest | Covered |
| SOD-09 | Only Supervisor creates/clears downtime; note; Manager notified | Rbac/DowntimePermissionTest; Fleet/DowntimeTest::test_clear_supervisor_ok_audited_and_manager_notified, test_note_required_at_least_10_characters; MRS::test_downtime_follows_the_supervisor_role_for_multi_role_users | Covered + Added |
| SOD-10 | SA no operational permission; dist_admin no `admin:*`; retired empty | RCT::test_super_admin_has_no_operational_permission, test_operational_list_matches_section_5_2a, test_dist_admin_has_no_admin_permission, test_retired_roles_have_no_permissions, test_every_permission_is_classified, test_no_policy_references_retired_role | Covered |
| SOD-11 | Only the driver starts or finishes | FSG::test_helper_cannot_start, test_helper_cannot_finish; SG::test_helper_cannot_start | Covered |
| SOD-12 | `on_behalf_of` rules | Field/Events/FieldOnBehalfTest (with_login_refused, other_trip_refused, start_refused, flagged_on_board, only_the_driver_records_for_someone_else) | Covered |
| SOD-13 | Assist uploader not plan builder; 15 min; one device; two routes | Field/Assist/FieldAssistTest::test_plan_builder_refused, test_plan_builder_is_checked_again_at_upload, test_token_expires, test_other_device_refused, test_other_endpoint_refused | Covered |
| SOD-15 | Multi-role users per record | MRS | Covered |
| SOD-16 | Expiry edits audited, Manager notified within 7 days | Fleet/ExpiryEditAuditTest | Covered |
| SOD-17 | Role changes notify Manager and Super Admins | RoleAdminTest::test_notifications_sent | Covered |
| SOD-18 | Critical flag: Supervisor proposes, another Manager confirms | Readiness/ChecklistTemplateTest (critical_change_pending, label_edit_immediate, manager_confirms, proposer_cannot_confirm, super_admin_refused, audited); MRS | Covered |

## 5. SECURITY-PLAN 11 test list

| ST | Test (short) | Tests | Status |
|---|---|---|---|
| ST-01 | Seeder = 5.1; matrix over every route and role | RCT::test_seeder_equals_matrix; RRM; PRM; FRM (section 1) | Covered; six unbuilt routes **Gap** F-090-01 |
| ST-02 | dist_admin no `admin:*`, SA no operational, retired empty | RCT (see SOD-10) | Covered |
| ST-03 | Ability matrix; `field-assist` only on its two routes; issue route accepts credentials and no token | TAM (all tests); FieldAssistTest::test_other_endpoint_refused; AIR::test_credentials_issue_an_assist_token_even_when_a_useless_bearer_token_is_sent, test_a_valid_web_token_without_credentials_issues_nothing | Covered + Added (issue-route clause) |
| ST-04 | Unauthenticated gives 401 on every non-public route | RRM::test_every_principal_gets_the_documented_status (anonymous on every row); Auth/GuestApiRequestTest | Covered |
| ST-07 | Append-only tables, PG grants | AppendOnlyTriggerTest; Pg/AppendOnlyTriggerPgTest; Pg/DbGrantsTest; ImmutableColumnsTest | Covered |
| ST-30 | SSRF | Erp/ErpSsrfTest; Erp/ErpRealHandlerTest | Covered |
| ST-31 | ERP secret never exposed; re-encrypt | Erp/ErpSecretTest, Erp/ErpConnectionSecretTest; ReencryptCommandTest, ReencryptCoverageTest, Pg/ReencryptPgTest | Covered |
| ST-32 | Payload limits | Erp/ErpPayloadLimitsTest; ESS::test_changed_at_in_the_future_is_failed_and_never_moves_the_cursor, test_out_of_order_page_fails_the_run_without_moving_the_cursor, test_page_caps_end_the_run_partial_and_the_next_run_continues | Covered |
| ST-33 | Revision race, ERP never urgent, human edits kept | ESS::test_the_race_on_the_unique_key_is_treated_as_existing, test_human_edit_preserved; Pg/ErpConcurrencyPgTest; ErpPriorityTest | Covered |
| ST-34 | Mock in production refused; Sync now 409 and 6/min; quarantine retry roles | Erp/ErpMockGuardTest; EEP::test_sync_in_progress_409, test_rate_limit, test_quarantine_retry_roles | Covered |
| ST-40 | Each 8.1 event written once with the right actor | Security/AuditCoverageTest::test_every_section_8_1_event_has_an_entry, test_every_mapped_action_is_written_by_the_code | Covered |
| ST-41 | Shared phone, per-user ids | FEB::test_foreign_ids_not_found, test_event_id_reused; Field/FieldUploadTest::test_only_the_assigned_user_and_the_trips_own_stop | Covered |
| ST-42 | Device binding, revoke, 24 h, relogin | Field/FieldLoginTest::test_device_bound, test_wrong_device_401_audited, test_relogin_revokes_old; Field/Auth/FieldDeviceRevokeTest; Auth/AccessTokenIdleTest::test_field_token_refused_after_24h | Covered |
| ST-43 | Clock skew, late-after-expiry flags | Field/Events/FieldClockTest | Covered |
| ST-44 | Discard flow | Field/Events/FieldDiscardTest; Field/Reviews/EventReviewTest | Covered |
| ST-45 | Assist flow conditions | Field/Assist/FieldAssistTest; Pg/FieldAssistPgTest | Covered |
| ST-46 | On-behalf (SOD-12) | FieldOnBehalfTest | Covered |
| ST-47 | Upload hardening | Field/FieldUploadTest; Field/EvidenceServeTest::test_nosniff, test_content_type_fixed; RequestAttachmentTest | Covered |
| ST-48 | Cache Storage / IndexedDB empty after logout; CSP of `/app/` | Backend: Security/HardeningTest::test_api_responses_carry_the_baseline_headers_and_no_store, test_the_web_server_sends_the_adr_0006_csp_everywhere. Browser storage wipe: `frontend/src/field/session.test.js` only | **Gap** F-090-07 (S9 browser check) |
| ST-49 | Login timing, message equality, throttle, lock | Auth/LoginHardeningTest (unknown_user_same_message, backoff_state_is_the_same_for_an_unknown_username, lock_after_10_failures), LoginAtomicThrottleTest, LoginAuditTest | Covered |
| ST-50 | Old client refused | Field/Auth/ClientVersionGateTest | Covered |
| ST-60..63 | Role administration, setup mode | RoleAdminTest, SetupModeTest, Pg/RoleAdminPgTest | Covered |
| ST-64 | Role removed; token lifetime; idle | Admin/RoleRemovedTokenTest; Auth/TokenLifetimeTest; Auth/AccessTokenIdleTest | Covered |
| ST-65 | Plan audit in the same transaction | PlanAuditTest::test_every_mutating_route_audits, test_audit_failure_rolls_back, test_new_plan_action_counts_as_editor, test_loading_check_not_editor | Covered |
| ST-66 | SOD-18 flow, `PUT checklist-template` row | ChecklistTemplateTest; RRM row `PUT /readiness/checklist-template` | Covered |
| ST-70 | Cutover mapping | RoleCutoverTest::test_maps_users_per_table, test_planner_and_fleet_get_one_supervisor_row, test_deactivates_roleless_users, test_report_lists_multi_role_users | Covered |
| ST-71 | After cutover: tokens dead, `admin` role empty, counts | RoleCutoverTest::test_tokens_revoked, test_admin_role_has_no_permissions, test_refuses_below_two_managers_two_super_admins | Covered |
| ST-72 | Idempotent re-run; demo accounts absent in production | RoleCutoverTest::test_second_run_refused; RCT::test_production_seeding_creates_the_catalogue_and_only_the_primary_super_admin | Covered |
| ST-73 | Rollback | RoleCutoverRollbackTest::test_dist_admin_granted_after_cutover_has_no_rights, test_rollback_deletes_tokens_of_snapshot_users_and_counts_grants | Covered |
| ST-80 | PII visibility by role | Fleet/CrewPiiVisibilityTest::test_endpoint_by_role, test_availability_and_plan_views_never_carry_crew_pii, test_write_responses_do_not_echo_clear_numbers; Fleet/AvailabilityRedactionTest | Covered |
| ST-81 | Reveal rate limit and alert | Fleet/PiiRevealTest; Security/AlertRulesTest::test_al08_pii_reveal_threshold_tells_super_admin_and_manager | Covered |
| ST-82 | KTP and SIM ciphertext | Fleet/CrewPiiAtRestTest; Pg/CrewPiiPgTest | Covered |
| ST-83 | Alert rules AL-01..14 | Security/AlertRulesTest (al01..al13 are named) | Covered; AL-14 not named, **Gap** F-090-04 |
| ST-84 | Production boot refuses `APP_DEBUG=true`; headers; HSTS | ProductionConfigGuardTest; Security/HardeningTest::test_hsts_only_over_https_in_production | Covered; public HTTPS redirect is post-deploy, **Gap** F-090-07 |
| ST-85 | Lockout does not block a trip in progress | Auth/LockoutDoesNotBlockIssuedTokenTest; LoginHardeningTest::test_other_ip_does_not_lock | Covered |
| ST-90 | ZAP authenticated baseline | Not a PHPUnit test (S9 tooling) | **Gap** F-090-07 |
| ST-91 | Mass assignment and type tests | MassAssignmentRequestTest; Security/HardeningTest::test_jsonb_items_refuse_unknown_keys, test_field_event_payloads_drop_unknown_keys, test_vehicle_update_ignores_protected_fields, test_user_update_cannot_raise_privileges_through_the_body | Covered |
| ST-92 | Mutation endpoints throttled | Security/HardeningTest::test_every_api_mutation_route_is_throttled, test_unprefixed_throttles_do_not_share_one_counter_per_user; PlanGherkinGapsTest::test_the_validate_endpoint_is_rate_limited | Covered |

## 6. Gaps and findings

| ID | Finding | Kind | Owner / action |
|---|---|---|---|
| F-090-01 | Six routes of SECURITY-PLAN 5.1 are not registered: `GET /trips/{id}`, `POST /trips/{id}/dispatch-check`, `POST /trips/{id}/depart`, `POST /trips/{id}/return`, `GET /audit-logs`, `GET /reports/kpis/definitions`. No role can reach them (deny by absence), so there is no exposure. Their RBAC rows wait in `RbacMatrix::pending()`; RRM promotes them when the routes land. The backlog target "zero pending rows" needs these built or removed from the plan | Not built, not an app bug | Product owner / backend: build or drop. Test: PRG (incomplete) |
| F-090-02 | CR-01 E8 (ERP down, manual work and planning continue) has no combined test | Test gap, low risk | E2E T-087 or a service test |
| F-090-03 | CR-10 F2 words the helper-start refusal as HTTP 403; the batch API returns a per-event `rejected` + `ONLY_DRIVER_CAN_START` | Spec wording vs ADR-0004 | product-analyst: reword; no code change |
| F-090-04 | AL-14 of ST-83 is not named in AlertRulesTest | To confirm | security-engineer |
| F-090-05 | Exact 10-character urgent reason is not asserted over HTTP (19 and 500 are) | Test gap, minor | One case in RequestIntakeTest (outside the Rbac write scope) |
| F-090-06 | UI-only Gherkin lines (amber clash marker, card counts) rest on frontend unit tests; no Playwright assertion of the amber marker | Frontend | T-087 |
| F-090-07 | ST-48 browser storage wipe, ST-90 ZAP baseline and ST-84 public HTTPS redirect cannot be proven by PHPUnit | S9 / post-deploy | security-engineer, devops |

No application bug was found by the added tests: grants and revokes open and close routes on tokens issued earlier, nothing spills to other routes or users, and the assist-issue route ignores bearer tokens.

## 7. Summary

| Area | Rows | Covered | Added | Gap |
|---|---|---|---|---|
| RBAC matrix claims (section 1) | 13 | 11 | 1 (R11) | 1 (R13) |
| CR-0001 Gherkin rows (section 2) | 47 | 44 | 0 | 3 (E8, U3; B1 marker partly) |
| Section 3b capability rows | 14 | 13 | 1 (K7) | 0 new (K11 audit-log part is F-090-01) |
| SOD ids (section 4) | 17 | 16 | 1 (SOD-09 multi-role) | 0 |
| ST groups (section 5) | 43 | 38 | 1 (ST-03 clause) | 4 (ST-48, ST-83 AL-14, ST-84 post-deploy, ST-90) |

Suite numbers (SQLite and PostgreSQL) are in the T-090 closing row.
