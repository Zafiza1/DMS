<?php

namespace Tests\Feature\Security;

use App\Domain\Identity\Models\Role;
use App\Domain\Integrations\Erp\Sync\ErpStatusReport;
use App\Domain\Integrations\Models\ErpConnection;
use App\Domain\Integrations\Models\ErpSyncRun;
use App\Domain\Security\Alerts\AlertEngine;
use App\Domain\Security\Alerts\AlertRules;
use App\Domain\Security\Alerts\IntegrityViolations;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/**
 * T-084, ST-83 (SECURITY-PLAN §8.3): each rule fires, de-duplicates and stays quiet below its threshold; recorded-only
 * rules notify nobody (they were told inline). Findings are stored in `security_alerts`.
 */
class AlertRulesTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
        $this->now = CarbonImmutable::parse('2026-12-21 10:30:00');
        $this->travelTo($this->now);
        Cache::forget(IntegrityViolations::CACHE_KEY);
        Cache::forget(AlertRules::LAST_RUN_KEY);
    }

    private function evaluate(): array
    {
        return app(AlertEngine::class)->run($this->now);
    }

    private function audit(string $action, ?string $entityId, array $after = [], ?string $actor = null, ?string $ip = null, int $minutesAgo = 5): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(), 'actor_user_id' => $actor, 'action' => $action, 'entity_type' => 'x', 'entity_id' => $entityId,
            'after' => json_encode($after), 'ip' => $ip, 'created_at' => $this->now->subMinutes($minutesAgo)->toDateTimeString(),
        ]);
    }

    private function alerts(string $rule)
    {
        return DB::table('security_alerts')->where('rule', $rule)->get();
    }

    /** In-app `security.alert` notifications for a user. */
    private function told(User $user): int
    {
        return DB::table('notifications')->where('notifiable_id', $user->id)->where('data', 'like', '%security.alert%')->count();
    }

    public function test_al01_privileged_role_change_is_recorded_once_without_a_second_notification(): void
    {
        $this->audit('role.applied', (string) Str::uuid(), ['addRoles' => [Role::MANAGER], 'removeRoles' => [], 'targetUserId' => $this->admin->id, 'status' => 'applied']);
        $this->audit('role.applied', (string) Str::uuid(), ['addRoles' => [Role::SUPERVISOR], 'removeRoles' => [], 'targetUserId' => $this->admin->id]);
        $this->evaluate();
        $this->evaluate();

        $rows = $this->alerts('AL-01');
        $this->assertCount(1, $rows);
        $this->assertFalse((bool) $rows[0]->notified);
        $this->assertSame(0, $this->told($this->manager));
    }

    public function test_al02_credential_change_of_a_privileged_user_only(): void
    {
        $this->audit('user.credentials_changed', $this->manager->id, ['fields' => ['password']]);
        $this->audit('user.credentials_changed', $this->admin->id, ['fields' => ['password']]);
        $this->evaluate();

        $this->assertSame([$this->manager->id], $this->alerts('AL-02')->pluck('subject_id')->all());
    }

    public function test_al03_brute_force_per_user_and_per_ip(): void
    {
        for ($i = 0; $i < 9; $i++) {
            $this->audit('auth.login_failed', $this->admin->id, [], null, '10.0.0.9', 3);
        }
        $this->evaluate();
        $this->assertCount(0, $this->alerts('AL-03'), 'below 10 per user');

        $this->audit('auth.login_failed', $this->admin->id, [], null, '10.0.0.9', 3);
        for ($i = 0; $i < 30; $i++) {
            $this->audit('auth.login_failed', null, [], null, '10.0.0.7', 2);
        }
        $this->audit('auth.login_failed', $this->admin->id, [], null, '10.0.0.9', 20); // outside the 10-minute window
        $this->evaluate();
        $this->evaluate();

        $this->assertEqualsCanonicalizing(["user:{$this->admin->id}", 'ip:10.0.0.7'], $this->alerts('AL-03')->pluck('dedupe_key')->all());
        $this->assertSame(2, $this->told($this->superAdmin));
        $this->assertSame(0, $this->told($this->manager));
    }

    public function test_al04_three_device_mismatches_a_day_once_per_day(): void
    {
        $driver = $this->userWithRoles([Role::DRIVER]);
        $this->audit('auth.device_mismatch', $driver->id);
        $this->audit('auth.device_mismatch', $driver->id);
        $this->evaluate();
        $this->assertCount(0, $this->alerts('AL-04'));

        $this->audit('auth.device_mismatch', $driver->id, [], null, null, 3);
        $this->evaluate();
        $this->audit('auth.device_mismatch', $driver->id, [], null, null, 1);
        $this->evaluate();

        $this->assertCount(1, $this->alerts('AL-04'));
        $this->assertSame(1, $this->told($this->supervisor));
    }

    public function test_al05_vehicle_expiry_edit_is_recorded_only_and_a_crew_sim_edit_tells_the_manager(): void
    {
        $this->audit('vehicle.expiry_edited', (string) Str::uuid(), ['near_trip' => true]);
        $this->audit('vehicle.expiry_edited', (string) Str::uuid(), ['near_trip' => false]);
        $this->evaluate();

        $this->assertCount(1, $this->alerts('AL-05'));
        $this->assertSame(0, $this->told($this->manager), 'the vehicle case was told inline');

        $this->audit('crew.updated', (string) Str::uuid(), ['near_trip' => true]);
        $this->audit('crew.updated', (string) Str::uuid(), ['name' => 'x']);
        $this->evaluate();
        $this->evaluate();

        $this->assertCount(2, $this->alerts('AL-05'));
        $this->assertSame(1, $this->told($this->manager));
    }

    public function test_al06_downtime_clear_is_recorded_only(): void
    {
        $this->audit('vehicle.downtime_cleared', (string) Str::uuid());
        $this->evaluate();
        $this->evaluate();

        $this->assertCount(1, $this->alerts('AL-06'));
        $this->assertFalse((bool) $this->alerts('AL-06')[0]->notified);
    }

    public function test_al07_a_discard_tells_the_supervisor_and_a_wipe_is_recorded(): void
    {
        foreach (['stop.arrive', 'stop.depart', 'stop.arrive'] as $type) { // one wipe discards a whole queue: one alert, with a count
            $this->audit('field.event_discarded', (string) Str::uuid(), ['trip' => 'TR-NOPE', 'type' => $type, 'reason' => 'rejected']);
        }
        $this->audit('field.queue_wiped_by_assist', (string) Str::uuid(), ['count' => 3]);
        $this->evaluate();
        $this->evaluate();

        $rows = $this->alerts('AL-07');
        $this->assertCount(2, $rows);
        $discard = $rows->firstWhere('dedupe_key', 'trip:TR-NOPE');
        $this->assertSame(3, json_decode($discard->details, true)['count']);
        $this->assertSame(1, $this->told($this->supervisor));
        $this->assertSame(0, $this->told($this->manager), 'no dangerous goods on that trip, the wipe was notified inline');
    }

    public function test_al08_pii_reveal_threshold_tells_super_admin_and_manager(): void
    {
        $this->audit('crew.pii_reveal_alert', (string) Str::uuid(), ['count' => 21], $this->supervisor->id);
        $this->evaluate();
        $this->evaluate();

        $this->assertCount(1, $this->alerts('AL-08'));
        $this->assertSame(1, $this->told($this->superAdmin));
        $this->assertSame(1, $this->told($this->manager));
    }

    public function test_al09_erp_banner_is_recorded_once_an_hour(): void
    {
        $this->app->instance(ErpStatusReport::class, new class extends ErpStatusReport
        {
            public function __construct() {}

            public function build(): array
            {
                return ['banner' => ['code' => 'ERP_SYNC_FAILED', 'message' => 'Sinkronisasi ERP terakhir gagal.'], 'quarantined' => 0, 'lastRun' => ['status' => 'failed']];
            }
        });
        $this->evaluate();
        $this->evaluate();

        $this->assertCount(1, $this->alerts('AL-09'));
        $this->assertSame(0, $this->told($this->admin), 'the banner is the notification');
    }

    public function test_al10_erp_auth_failure_order_violation_future_change_and_refused_target(): void
    {
        ErpConnection::forceCreate(['system' => 'ERP-A', 'base_url' => 'https://erp.example.test', 'auth_type' => 'api_key', 'is_active' => true, 'interval_minutes' => 15]);
        $run = fn (string $code) => ErpSyncRun::forceCreate(['system' => 'ERP-A', 'trigger' => 'schedule', 'status' => 'failed', 'queued_at' => now(), 'started_at' => now(),
            'heartbeat_at' => now(), 'finished_at' => now()->subMinutes(2), 'error_code' => $code]);
        $run('ERP_AUTH_FAILED');
        $ordered = $run('ERP_ORDER_VIOLATION'); // run level, as ErpSyncService stores it
        $run('ERP_TIMEOUT'); // not an anomaly
        DB::table('erp_sync_run_items')->insert(['id' => (string) Str::uuid(), 'run_id' => $ordered->id, 'doc_type' => 'SO', 'doc_no' => 'SO-1',
            'revision' => 1, 'outcome' => 'failed', 'reason_code' => 'CHANGED_AT_IN_FUTURE', 'created_at' => now()->subMinutes(2)]);
        $this->audit('erp.target_refused', (string) Str::uuid(), ['reason' => 'BLOCKED_ADDRESS']); // written by GuardedErpHttp (ErpSsrfTest)
        $this->evaluate();
        $this->evaluate();

        $this->assertCount(4, $this->alerts('AL-10'));
        $this->assertSame(4, $this->told($this->superAdmin));
    }

    public function test_al11_mock_driver_only_in_production(): void
    {
        config(['erp.driver' => 'mock']);
        $this->evaluate();
        $this->assertCount(0, $this->alerts('AL-11'));

        $this->app['env'] = 'production';
        try {
            $this->evaluate();
            $this->evaluate();
        } finally {
            $this->app['env'] = 'testing';
        }
        $this->assertCount(1, $this->alerts('AL-11'));
    }

    public function test_al12_more_than_five_assist_sessions_a_week_and_disputes(): void
    {
        $driver = $this->userWithRoles([Role::DRIVER]);
        $session = fn (int $daysAgo) => DB::table('field_assist_sessions')->insert(['id' => (string) Str::uuid(), 'device_id' => (string) Str::uuid(),
            'supervisor_user_id' => $this->supervisor->id, 'driver_user_id' => $driver->id,
            'issued_at' => $this->now->subDays($daysAgo)->toDateTimeString(), 'expires_at' => $this->now->subDays($daysAgo)->addMinutes(5)->toDateTimeString()]);
        foreach ([1, 2, 3, 4, 5] as $d) {
            $session($d);
        }
        $session(9); // outside the week
        $this->evaluate();
        $this->assertCount(0, $this->alerts('AL-12'));

        $session(6);
        $this->audit('field.event_disputed', (string) Str::uuid());
        $this->evaluate();
        $this->evaluate();

        $this->assertEqualsCanonicalizing(["supervisor:{$this->supervisor->id}", 'audit:'], array_map(fn ($k) => str_starts_with($k, 'audit:') ? 'audit:' : $k, $this->alerts('AL-12')->pluck('dedupe_key')->all()));
        $this->assertSame(1, $this->told($this->manager), 'the dispute was told inline by FieldEventReviewService');
    }

    public function test_al13_a_healthy_trail_is_quiet_and_a_missing_guard_or_a_violation_fires(): void
    {
        $this->evaluate();
        $this->assertCount(0, $this->alerts('AL-13'), 'every guard trigger of migration 021 is in place');

        $this->audit('request.validated', (string) Str::uuid());
        $refused = false;
        try {
            // Refused by the append-only trigger (SQLite) or, as dms_app on PostgreSQL, by the grants first (42501).
            // The savepoint keeps a PostgreSQL test transaction usable after the refusal.
            DB::transaction(fn () => DB::table('audit_logs')->update(['action' => 'tampered']));
        } catch (QueryException $e) {
            $refused = true;
            $this->assertTrue(IntegrityViolations::isViolation($e), 'not recognised: '.($e->errorInfo[0] ?? $e->getCode()));
            IntegrityViolations::record($e);
        }
        $this->assertTrue($refused, 'the guard must refuse the update');
        $expected = ['violations'];
        if (DB::getDriverName() === 'sqlite') { // dropping a trigger needs the owner on PostgreSQL; the app role cannot
            DB::statement('DROP TRIGGER dms_audit_logs_update');
            $expected[] = 'trigger:dms_audit_logs_update';
        }
        $this->evaluate();
        $this->evaluate();

        $this->assertEqualsCanonicalizing($expected, $this->alerts('AL-13')->pluck('dedupe_key')->all());
        $this->assertSame('critical', $this->alerts('AL-13')[0]->severity);
        $this->assertSame(count($expected), $this->told($this->superAdmin));
    }

    public function test_al13_a_grant_refusal_of_the_app_role_counts_but_other_permission_errors_do_not(): void
    {
        $refused = fn (string $message) => new QueryException('pgsql', 'update audit_logs set action = ?', [], new \PDOException($message));
        $grant = $refused('SQLSTATE[42501]: Insufficient privilege: 7 ERROR:  permission denied for table audit_logs');
        $grant->errorInfo = ['42501', 7, 'ERROR:  permission denied for table audit_logs'];
        $other = $refused('SQLSTATE[42501]: Insufficient privilege: 7 ERROR:  permission denied for table vehicles');
        $other->errorInfo = ['42501', 7, 'ERROR:  permission denied for table vehicles'];

        $this->assertTrue(IntegrityViolations::isViolation($grant));
        $this->assertFalse(IntegrityViolations::isViolation($other));
    }

    public function test_after_an_outage_the_engine_looks_back_to_its_last_run_at_most_a_day(): void
    {
        $this->audit('crew.pii_reveal_alert', (string) Str::uuid(), ['count' => 21], $this->supervisor->id, null, 180);
        $this->evaluate();
        $this->assertCount(0, $this->alerts('AL-08'), 'first run: default 60-minute lookback');

        Cache::put(AlertRules::LAST_RUN_KEY, $this->now->subHours(4)->toIso8601String());
        $this->evaluate();
        $this->assertCount(1, $this->alerts('AL-08'), 'the 3-hour-old event is in the gap since the last run');

        $this->audit('crew.pii_reveal_alert', (string) Str::uuid(), ['count' => 21], $this->supervisor->id, null, 60 * 30);
        Cache::put(AlertRules::LAST_RUN_KEY, $this->now->subDays(3)->toIso8601String());
        $this->evaluate();
        $this->assertCount(1, $this->alerts('AL-08'), 'capped at 24 hours');
    }

    public function test_al14_role_anomalies(): void
    {
        $both = $this->userWithRoles([Role::DIST_ADMIN, Role::SUPERVISOR]);
        $none = User::factory()->create(['is_active' => true]);
        User::factory()->create(['is_active' => false]); // inactive without a role: not an anomaly
        $this->audit('user.created', $both->id, ['role' => Role::DIST_ADMIN]);
        $this->evaluate();
        $this->evaluate();

        $keys = $this->alerts('AL-14')->pluck('dedupe_key')->all();
        $this->assertContains("combo:{$both->id}", $keys);
        $this->assertContains("norole:{$none->id}", $keys);
        $this->assertCount(3, $keys);
        $this->assertSame(2, $this->told($this->manager), 'combo + no role; the new user was notified inline');
    }

    public function test_a_failing_rule_does_not_stop_the_others(): void
    {
        $this->app->instance(ErpStatusReport::class, new class extends ErpStatusReport
        {
            public function __construct() {}

            public function build(): array
            {
                throw new \RuntimeException('erp down');
            }
        });
        $this->audit('crew.pii_reveal_alert', (string) Str::uuid(), ['count' => 21], $this->supervisor->id);

        $result = $this->evaluate();

        $this->assertSame(['AL-09'], $result['failedRules']);
        $this->assertCount(1, $this->alerts('AL-08'));
    }

    public function test_the_command_runs_the_engine(): void
    {
        $this->artisan('dms:security-alerts')->assertSuccessful();
    }
}
