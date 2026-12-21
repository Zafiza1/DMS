<?php

namespace Tests\Feature\Security;

use App\Domain\Identity\Models\Role;
use App\Domain\Security\Alerts\WeeklyAccessReport;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\IntakeFixtures;
use Tests\TestCase;

/** T-084 (PC-06, Q-S7-2): the weekly access report counts the last 7 days and reaches the Manager only. */
class WeeklyAccessReportTest extends TestCase
{
    use IntakeFixtures, RefreshDatabase;

    private CarbonImmutable $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIntake();
        $this->now = CarbonImmutable::parse('2026-12-21 07:00:00');
        $this->travelTo($this->now);
    }

    private function audit(string $action, ?string $actor = null, array $after = [], int $daysAgo = 1): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid(), 'actor_user_id' => $actor, 'action' => $action, 'entity_type' => 'x', 'entity_id' => (string) Str::uuid(),
            'after' => json_encode($after), 'created_at' => $this->now->subDays($daysAgo)->toDateTimeString(),
        ]);
    }

    public function test_the_report_counts_the_last_seven_days(): void
    {
        // Deltas against a baseline: on PostgreSQL other tests' committed audit rows may fall in the same week.
        $base = app(WeeklyAccessReport::class)->build($this->now);
        $this->audit('role.applied');
        $this->audit('user.credentials_changed');
        $this->audit('role.applied', null, [], 9); // older than a week
        foreach ([1, 2, 3] as $d) {
            $this->audit('crew.pii_revealed', $this->supervisor->id, ['field' => 'id_number'], $d);
        }
        $this->audit('crew.pii_revealed', $this->manager->id);
        $this->audit('field.event_discarded');
        $this->audit('field.event_disputed');
        $this->userWithRoles([Role::DIST_ADMIN, Role::SUPERVISOR]);
        User::factory()->create(['is_active' => true]);
        DB::table('security_alerts')->insert(['id' => (string) Str::uuid(), 'rule' => 'AL-03', 'severity' => 'critical', 'dedupe_key' => 'user:x',
            'window_start' => $this->now->subDay()->toDateTimeString(), 'summary' => 's', 'recipients' => '[]', 'created_at' => $this->now->subDay()->toDateTimeString()]);

        $r = app(WeeklyAccessReport::class)->build($this->now);

        $this->assertSame(2, $r['privilegedChanges'] - $base['privilegedChanges']);
        $this->assertSame(4, $r['piiReveals']['total'] - $base['piiReveals']['total']);
        $this->assertContains(['userId' => $this->supervisor->id, 'count' => 3], $r['piiReveals']['topUsers']);
        $this->assertSame(1, $r['discards'] - $base['discards']);
        $this->assertSame(1, $r['disputes'] - $base['disputes']);
        $this->assertSame(1, $r['roleAnomalies']['distAdminAndSupervisor'] - $base['roleAnomalies']['distAdminAndSupervisor']);
        $this->assertGreaterThanOrEqual(1, $r['roleAnomalies']['activeWithoutRole']);
        $this->assertSame(1, ($r['alertsByRule']['AL-03'] ?? 0) - ($base['alertsByRule']['AL-03'] ?? 0));
        $this->assertStringNotContainsString('id_number', json_encode($r), 'counts and ids only');
    }

    public function test_the_report_reaches_managers_only(): void
    {
        $this->artisan('dms:security-weekly-report')->assertSuccessful();

        $sent = fn (User $u) => DB::table('notifications')->where('notifiable_id', $u->id)->where('data', 'like', '%security.weekly_report%')->count();
        $this->assertSame(1, $sent($this->manager));
        $this->assertSame(0, $sent($this->superAdmin));
        $this->assertSame(0, $sent($this->supervisor));
    }

    public function test_the_bell_text_carries_the_headline_numbers(): void
    {
        app(WeeklyAccessReport::class)->send($this->now);

        $this->actingAs($this->manager)->getJson('/api/v1/notifications')->assertOk()
            ->assertJsonPath('data.0.message', fn (string $m) => str_starts_with($m, 'Laporan akses mingguan 14/12–21/12/2026: ') && str_contains($m, 'perubahan hak akses'));
    }
}
