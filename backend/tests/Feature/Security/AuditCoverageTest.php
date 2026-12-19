<?php

namespace Tests\Feature\Security;

use App\Support\Errors\SecurityDeniedLog;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * T-086 SR-40 / ST-40: every audit event SECURITY-PLAN §8.1 names is either written by the code (the literal action,
 * possibly under the name the code settled on), recorded in an append-only table, written to the security log, or
 * an explicit, owned gap. A new §8.1 event without an entry here, or an action the code no longer writes, fails.
 *
 * Behaviour (right actor, written once) is covered by each area's own tests; this guards the catalogue.
 */
class AuditCoverageTest extends TestCase
{
    /** Plan event => how it is recorded. A string is the audit action the code writes. */
    private const MAP = [
        // Authentication
        'auth.login' => 'auth.login', 'auth.login_failed' => 'auth.login_failed', 'auth.locked' => 'auth.locked',
        'auth.logout' => 'auth.logout', 'auth.device_mismatch' => 'auth.device_mismatch', 'auth.field_login' => 'auth.field_login',
        'auth.password_changed' => 'user.password_changed',
        'auth.token_revoked' => 'auth.revoke_all_tokens',
        // Role administration
        'role.change_requested' => 'role.change_requested', 'role.change_confirmed' => 'role.confirmed', 'role.change_rejected' => 'role.rejected',
        'role.change_cancelled' => 'role.cancelled', 'role.change_applied' => 'role.change_applied', 'role.change_expired' => 'role.expired',
        'role.confirmed' => 'role.confirmed', 'role.rejected' => 'role.rejected', 'role.cancelled' => 'role.cancelled', 'role.applied' => 'role.applied', 'role.expired' => 'role.expired',
        'user.created' => 'user.created', 'user.deactivated' => 'user.deactivated', 'user.credentials_changed' => 'user.credentials_changed',
        'user.link_crew' => 'crew.updated', // `user_id` is an audited crew field (CrewMemberController::AUDITED)
        'role.setup_warning' => 'role.setup_warning', 'system.setup_closed' => 'system.setup_closed',
        // ERP
        'erp.connection_changed' => 'erp.connection.updated', 'erp.connection_tested' => 'erp.connection.tested',
        'erp.sync_triggered' => 'erp.sync_triggered', 'erp.quarantine_retry' => 'erp.quarantine.retried',
        // Requests and plans
        'request.validated' => 'request.validated', 'request.erp_revision_applied' => 'request.erp_updated',
        'plan.created' => 'plan.created', 'plan.updated' => 'plan.updated', 'plan.allocated' => 'plan.allocated', 'plan.submitted' => 'plan.submitted',
        'plan.approved' => 'plan.approved', 'plan.rejected' => 'plan.rejected', 'plan.cancelled' => 'plan.cancelled', 'plan.changed' => 'plan.changed',
        'plan.change_requested' => 'plan_change.requested', 'plan.trip_assigned' => 'plan.trip_assigned', 'plan.trip_cancelled' => 'plan.trip_cancelled',
        'trip.dispatch_checked' => ['gap' => 'dispatch check route (TripPolicy::dispatchCheck) not built; readiness start gate covers the check today'],
        // Fleet
        'vehicle.document_expiry_edited' => 'vehicle.expiry_edited',
        'crew.document_expiry_edited' => ['gap' => 'T-084: crew.updated records the SIM expiry change, but not the nearest trip date AL-05 needs'],
        'vehicle.downtime_created' => 'vehicle.downtime_created', 'vehicle.downtime_cleared' => 'vehicle.downtime_cleared',
        'readiness.template_changed' => 'readiness.template_changed', 'readiness.template_critical_confirmed' => 'readiness.template_critical_confirmed',
        'vehicle.status_changed' => 'vehicle.status_changed', 'loading_check.recorded' => 'loading_check.recorded', 'crew.pii_revealed' => 'crew.pii_revealed',
        // Locations (T-055 review)
        'location.created' => 'location.created', 'location.created_via_request' => 'location.created_via_request', 'location.updated' => 'location.updated',
        'location.deactivated' => 'location.deactivated', 'location.reactivated' => 'location.reactivated', 'location.migrated_from_requests' => 'location.migrated_from_requests',
        // Cutover (T-054)
        'migration.role_mapped' => 'migration.role_mapped', 'migration.tokens_revoked' => 'migration.tokens_revoked',
        'migration.users_deactivated' => 'migration.users_deactivated', 'migration.rollback' => 'migration.rollback',
        'field.device_revoked' => 'field.device_revoked',
        // Field (event rows are append-only: the row is the record, SECURITY-PLAN §8.2)
        'field.event_rejected' => ['table' => 'field_events'], 'field.event_resent' => ['table' => 'field_events'], 'field.on_behalf' => ['table' => 'field_events'],
        'field.event_discarded' => 'field.event_discarded', 'field.assist_session' => 'field.assist_issued', 'field.assist_upload' => 'field.assist_uploaded',
        'field.queue_wiped_by_assist' => 'field.queue_wiped_by_assist', 'field.driver_confirmed_assist' => 'field.event_confirmed',
        'field.driver_disputed_assist' => 'field.event_disputed', 'field.event_review_set' => 'field.event_reviewed',
        // Refusals (SEC-10): security log, not business audit
        'security.denied' => ['log' => SecurityDeniedLog::EVENT],
    ];

    /** Owned gaps; adding one is a deliberate change to this number. */
    private const KNOWN_GAPS = 2;

    public function test_every_section_8_1_event_has_an_entry(): void
    {
        $plan = File::get(base_path('../docs/security/SECURITY-PLAN.md'));
        $section = substr($plan, strpos($plan, '### 8.1'), strpos($plan, '### 8.2') - strpos($plan, '### 8.1'));
        preg_match_all('/`([a-z_]+\.[a-z_.]+)`/', $section, $m);
        $events = array_values(array_unique(array_filter($m[1], fn (string $e) => ! str_contains($e, '.%') && ! str_ends_with($e, '.'))));

        $unmapped = array_values(array_diff($events, array_keys(self::MAP)));
        $this->assertSame([], $unmapped, "SECURITY-PLAN §8.1 events without an entry in AuditCoverageTest::MAP:\n".implode("\n", $unmapped));
    }

    public function test_every_mapped_action_is_written_by_the_code(): void
    {
        $code = collect(File::allFiles(app_path()))->filter(fn ($f) => $f->getExtension() === 'php')->map(fn ($f) => $f->getContents())->implode("\n");
        $missing = [];
        $gaps = 0;
        foreach (self::MAP as $event => $how) {
            if (is_array($how)) {
                $gaps += isset($how['gap']) ? 1 : 0;

                continue;
            }
            if (! str_contains($code, "'{$how}'") && ! str_contains($code, "\"{$how}\"")) {
                $missing[] = "{$event} => {$how}";
            }
        }

        $this->assertSame([], $missing, "Audit actions not found in app/:\n".implode("\n", $missing));
        $this->assertSame(self::KNOWN_GAPS, $gaps, 'The number of owned §8.1 gaps changed; update KNOWN_GAPS and the PR notes.');
    }
}
