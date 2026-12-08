# T-034 Traceability: Sprint 2 backlog §3 and §7a to backend tests

Status: **Covered** = proven by an existing test; **Added** = new in T-034 (alone or on top of weaker existing coverage); **Gap** = not provable here (reason given).
File prefix `Feature/` omitted. New files: `PlanningRbacMatrixTest`, `PlanStateTransitionMatrixTest`, `CargoRuleMatrixTest`, `PlanGherkinGapsTest`.
Abbreviations: CE = ConstraintEngineTest, PB = PlanBuilderApiTest, PL = PlanLifecycleTest, PC = PlanChangeTest, PCQ = PlanChangeQaTest, PA = PlanningAuthorizationTest, FA = FleetApiTest, GG = PlanGherkinGapsTest, RBAC = PlanningRbacMatrixTest, STM = PlanStateTransitionMatrixTest, CRM = CargoRuleMatrixTest.

## §3 Gherkin

| # | Scenario line / example row | Tests | Status |
|---|---|---|---|
| S1 | Split 100 into 60+40: 2 shipments, each with DR, plan, own qty and trip | PB::test_planner_splits_one_request_60_40_across_two_trucks; GG::test_a_clean_60_40_split_validates_without_findings_and_can_be_submitted | Covered + Added |
| S2 | validate returns no violations | CE::test_split_60_40_on_two_eligible_trucks_is_clean; GG (same clean 60/40 test, over HTTP) | Covered + Added |
| S3 | Split sums to 90 -> QTY_MISMATCH, submit 422 | GG::test_a_split_that_does_not_sum_to_the_request_is_qty_mismatch_and_submit_is_rejected (sums to 90); CE::test_split_must_sum_to_the_requested_quantity (engine) | Added |
| S4 | Split sums to 110 -> QTY_MISMATCH, submit 422 | GG::test_a_split_that_does_not_sum... (sums to 110) | Added |
| C1 | Consolidate 4 DRs: TRIP-001 has 4 trip jobs | PB::test_four_requests_consolidated_on_one_trip_keep_their_own_jobs; PlanningSchemaTest::test_four_requests_consolidate_into_one_trip_with_independent_job_status; CE::test_consolidating_four_requests_on_one_trip_within_capacity_is_clean | Covered |
| C2 | Stop order Gudang -> ... -> Gudang (delivery x3, pickup on return leg) | GG::test_four_consolidated_requests_become_planned_together_and_keep_independent_statuses; PB (depot/delivery/pickup/depot roles) | Added |
| C3 | Each DR keeps an independent status | GG::test_four_consolidated... (cancel one DR, others stay planned); PlanningSchemaTest (independent job status) | Added |
| C4 | After manager approval all four DRs are `planned` | GG::test_four_consolidated...; STM::test_requests_are_planned_by_approval_and_released_by_cancelling_the_active_plan | Added |
| H1 | Outline: Truk-01 cap 1000 kg, 1200 kg general -> CAPACITY_WEIGHT; submit 422 | CE::test_overweight_trip_is_blocked; PL::test_submit_is_blocked_by_errors_and_needs_acknowledged_warnings; GG::test_unsafe_assignment_is_an_error_in_validate_and_blocks_submit_with_422 (overweight) | Covered + Added |
| H2 | Outline: Pickup (eligible general) + pressurized_gas -> CARGO_NOT_ELIGIBLE; submit 422 | CE::test_gas_on_a_vehicle_not_registered_for_it_is_blocked; GG::test_unsafe_assignment... (pickup_gas); CRM::test_cargo_not_eligible_exactly_when_the_vehicle_is_not_registered_for_the_class (30 class x vehicle rows) | Covered + Added |
| H3 | Outline: pressurized_gas + liquid_gas on one trip -> CARGO_INCOMPATIBLE; submit 422 | CE::test_pressurized_and_liquid_gas_may_not_share_a_trip; GG::test_unsafe_assignment... (mixed_gases); CRM::test_seeded_rule_table_decides_whether_two_classes_may_share_a_trip (20 ordered pairs) | Covered + Added |
| H4 | Outline: Truk-01 already on TRIP-002 same date/shift -> VEHICLE_DOUBLE_BOOKED; submit 422 | CE::test_vehicle_double_booked_by_another_plan_or_inside_the_plan; PL (VEHICLE_DOUBLE_BOOKED at approval); GG::test_unsafe_assignment... (vehicle_booked) | Covered + Added |
| H5 | Outline: Truk-02 with driver D1 on TRIP-002 same shift -> CREW_DOUBLE_BOOKED; submit 422 | CE::test_crew_double_booked_or_inactive; PB::test_one_driver_on_two_trips_is_a_constraint_finding_not_a_format_error; GG::test_unsafe_assignment... (crew_booked) | Covered + Added |
| W1 | Time window 08-12 scheduled 14:00 -> warning TIME_WINDOW_MISSED | CE::test_time_window_and_deadline_are_warnings; GG::test_time_window_miss_is_a_warning_and_submit_is_allowed_only_after_acknowledgement | Covered + Added |
| W2 | Submit allowed after acknowledgement (not before; audited; manager can still approve) | GG::test_time_window_miss_is_a_warning...; PL::test_submit_is_blocked_by_errors_and_needs_acknowledged_warnings (DEADLINE_MISSED) | Added |
| R1 | Authorised user sets (pressurized_gas, fragile) allowed -> CARGO_INCOMPATIBLE disappears | CE::test_rule_change_by_manager_lifts_the_block_and_is_audited | Covered |
| R2 | The change is audited (old/new, updated_by) | CE::test_rule_change_by_manager_lifts_the_block_and_is_audited; CE::test_rule_governance_per_apr_0006 | Covered |
| A1 | Planner P, admin, auditor approve -> 403, plan unchanged | PL::test_only_a_manager_other_than_builder_and_submitter_approves; RBAC (approve pending plan x 12 principals); STM (pending_approval + approve) | Covered + Added |
| A2 | Manager approves with clean validate -> active, DRs planned, audit row | PL::test_approval_activates_plan_trips_requests_and_stores_version_1; STM::test_state_and_action_give_the_expected_outcome_and_side_effects | Covered + Added |
| A3 | Plan with unresolved errors cannot be approved by the manager (422) | PL::test_approval_rechecks_constraints_at_that_moment | Covered |
| A4 | Unassigned driver / vehicle / schedule cannot be submitted (FR-011/FR-018) | GG::test_a_trip_without_driver_vehicle_or_schedule_cannot_be_submitted (3 rows); CE::test_no_unassigned_job (engine) | Added |
| M1 | Planner PATCHes the active plan directly -> 403 | PC::test_vehicle_change_is_pending_until_the_manager_approves_it_as_version_2; PB::test_patch_replaces_a_draft_and_active_plans_are_immutable; STM (active + patch) | Covered + Added |
| M2 | Planner submits change (kind=vehicle, reason required) -> pending, plan unchanged | PC::test_vehicle_change_is_pending...; PC::test_kind_limits_the_fields... | Covered |
| M3 | Manager approves, constraints pass -> version 2, snapshot saved, requester notified | PC::test_vehicle_change_is_pending...; PC::test_plan_cancellation_audits_and_announces_each_closed_change | Covered |
| M4 | Approving own change request -> 403 | PC::test_only_a_manager_other_than_the_requester_decides; PA::test_change_request_decided_by_manager_other_than_requester | Covered |
| M5 | Change failing constraints is rejected with violations | PC::test_a_change_that_breaks_constraints_is_refused_with_violations; PC::test_approval_rechecks_constraints_and_keeps_the_change_pending_on_errors | Covered |
| F1 | fleet_coordinator POST /vehicles -> 201 | FA::test_fleet_coordinator_registers_a_vehicle_and_it_is_audited | Covered |
| F2 | Planner POST /vehicles -> 403 | FA::test_planner_cannot_register_but_can_list_vehicles; RBAC (create vehicle x 12) | Covered + Added |
| F3 | Duplicate plate -> 422 | FA::test_duplicate_plate_and_unknown_cargo_class_are_rejected | Covered |
| F4 | Vehicle in maintenance returns unavailable in availability | FA::test_vehicle_in_maintenance_is_unavailable; FA::test_availability_by_vehicle_status | Covered |
| F5 | Vehicle in maintenance cannot be assigned (plan blocked at submit, recovers when available) | GG::test_a_vehicle_in_maintenance_is_unavailable_and_cannot_be_assigned_to_a_submitted_plan; PB::test_unusable_vehicle_and_inactive_crew_are_saved_and_reported; PL (VEHICLE_UNAVAILABLE at approval) | Added |
| F6 | T-032 Plan Builder UI scenario | UI task: Playwright in T-036 | Gap (out of scope: frontend) |

## Cross-cutting matrices added by T-034

| Matrix | Test | Size |
|---|---|---|
| RBAC: 31 endpoint rows x (9 roles + 3 deactivated + anonymous): 401 / 403 / exact success status | RBAC::test_every_principal_gets_the_expected_status | 31 cases, 13 principals each |
| Destructive routes absent (405) for plan, vehicle, crew, rule, change | RBAC::test_destructive_routes_do_not_exist_for_any_role | 6 |
| Deactivated users denied | RBAC::test_deactivated_users_are_denied_even_where_their_role_is_allowed | 1 |
| 5 states x 8 actions: HTTP status, plan status after, request validated/planned | STM::test_state_and_action_give_the_expected_outcome_and_side_effects | 40 |
| Bad input from a permitted actor: 422, no change | STM::test_a_permitted_actor_with_bad_input_gets_422_and_nothing_changes | 6 |
| Stale action under row lock: 409, nothing changed | STM::test_a_stale_action_is_refused_with_a_conflict_under_the_row_lock | 14 |
| 20 ordered class pairs vs seeded strict defaults | CRM::test_seeded_rule_table_decides_whether_two_classes_may_share_a_trip | 20 |
| 5 classes x 6 vehicle eligibility lists | CRM::test_cargo_not_eligible_exactly_when_the_vehicle_is_not_registered_for_the_class | 30 |

## §7a carry-forward rows (T-025..T-028)

| # | Requirement | Tests | Status |
|---|---|---|---|
| 1 | T-025: only manager edits rules (admin read); never deleted; audit old/new + updated_by; provisional only with HSE | PA::test_cargo_rules_are_edited_by_manager_only_and_never_added_or_removed; CE::test_cargo_rules_api_permissions_and_validation; CE::test_rule_governance_per_apr_0006; RBAC (update cargo rule, destructive routes) | Covered + Added |
| 2 | T-025: deny by default (`allows()`); double booking via `trip_crew` | CE::test_missing_pair_row_fails_closed; PlanningSchemaTest::test_missing_pair_is_forbidden; CRM::test_every_rule_row_in_the_database_agrees_with_what_the_engine_enforces; CE::test_crew_double_booked_or_inactive | Covered + Added |
| 3 | T-026: shared code sequence for DP-/SHP-/TRIP- | PB::test_schedule_order_and_code_formats; PB::test_resaving_with_returned_keys_keeps_codes_and_reports_job_links | Covered (behaviour; the refactor itself is not unit-tested) |
| 4 | T-026: planned_qty line validation, per-item sum (QTY_MISMATCH), job request = shipment request | CE::test_invalid_shipment_lines_are_errors; CE::test_duplicate_or_malformed_lines...; PB::test_structural_input_errors_are_rejected; GG (90/110) | Covered + Added |
| 5 | T-026/27: server-side fields never from input; driver derived from crew | PB::test_server_side_fields_cannot_be_injected; CE::test_two_drivers_on_one_trip_is_an_error; PCQ::test_crew_change_derives_driver_and_blocks_missing_driver | Covered |
| 6 | T-027/28: SoD (approver != creator/submitter; decider != requester); versions append-only | PL::test_a_manager_who_edited_the_plan_cannot_approve_it; PA::test_manager_cannot_approve_a_plan_they_built_or_submitted; PC::test_only_a_manager_other_than_the_requester_decides; PlanningSchemaTest::test_plan_versions_are_append_only | Covered |
| 7 | T-024..28: every action authorizes; list scoped; resources expose only needed fields | RBAC::test_every_principal_gets_the_expected_status (all 31 endpoint rows, all principals); PB::test_plan_detail_exposes_no_crew_pii; PA::test_plan_ability_matrix | Added |
| 8 | T-027: submit sets submitted_by/at; approve denied when null; audit approve/reject/decide/cancel | PL::test_submit_is_blocked_by_errors_and_needs_acknowledged_warnings; PA::test_pending_plan_without_recorded_submitter_cannot_be_approved; GG::test_every_plan_and_change_decision_is_audited_with_the_acting_user | Covered + Added |
| 9 | T-027: validate authorised, redacted for non-builders | PL::test_validate_returns_the_engine_summary_for_builders_only; PL::test_viewers_do_not_see_other_plans_trip_codes_in_violations; PL::test_versions_hide_other_plans_trip_codes_from_non_builders | Covered |
| 10 | T-027: validate rate-limited | GG::test_the_validate_endpoint_is_rate_limited | Added |
| 11 | T-027: approve re-runs checker and snapshots violations; lockForUpdate closes the race | PL::test_approval_rechecks_constraints_at_that_moment; PL::test_approval_activates_plan_trips_requests_and_stores_version_1; STM stale-action matrix | Covered; true concurrent locking is a **Gap** (SQLite ignores FOR UPDATE; needs two PostgreSQL connections) |
| 12 | T-027: warnings need explicit acknowledgement; gas-pair warning only via HSE rule change | PL::test_submit_is_blocked_by_errors_and_needs_acknowledged_warnings; GG::test_time_window_miss...; CE::test_rule_governance_per_apr_0006 | Covered + Added |
| 13 | T-027: stale/wrong-state actions -> 409 never 500; one-live-plan exclusivity; every transition audited | PL::test_approval_rechecks_the_requests; PL::test_approving_a_version_the_manager_did_not_review_is_refused; PB::test_a_request_can_be_in_only_one_live_plan; STM (stale matrix, 14 cases); GG audit test | Covered + Added |
| 14 | T-028: requestChange policy; requester != decider; lock order; SoD and version re-check; version bump + append-only snapshot; trips under way; 409 races; redaction | PC::* (16 tests), PCQ::* (14 tests); STM (draft/pending/superseded/cancelled + change -> 403, active -> 201); RBAC (change endpoints) | Covered + Added |
| 15 | T-028: change endpoints throttled | route has `throttle:30,1`, same mechanism proven on validate (row 10) | **Gap** (low value: not tested per route) |
| 16 | Follow-ups (T-030/T-031/T-032/T-033, frontend, pagination, DB-level SoD) | not T-034 scope | Gap (out of scope) |

## Summary

| | Covered only | Covered + Added | Added only | Gap |
|---|---|---|---|---|
| §3 scenario lines (32) | 11 | 12 | 8 | 1 (F6: T-032 UI, belongs to T-036) |
| §7a rows (16) | 5 (row 11 with a concurrency caveat) | 7 | 2 | 2 (row 15 per-route throttle; row 16 follow-ups out of scope) |

Backend suite: 228 tests before, 404 after (176 new: RBAC 38, STM 62, CRM 60, GG 16).
