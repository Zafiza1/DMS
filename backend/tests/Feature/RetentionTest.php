<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\AppSetting;
use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** T-085 (PC-05): retention commands delete only past the horizon, and only when the policy is set. */
#[Group('pg-owner')]
class RetentionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // On PostgreSQL the jobs default to the pgsql_owner connection, a second connection that cannot see this test's
        // uncommitted rows and whose audit rows would outlive it. This class runs in the owner pass (group pg-owner),
        // so the default connection is already the owner and stays inside the rolled-back transaction.
        config(['retention.connection' => config('database.default')]);
    }

    private function policy(string $key, int $days): void
    {
        AppSetting::create(['key' => 'retention.'.$key, 'value' => $days]);
    }

    private function leaver(int $daysAgo, array $extra = []): CrewMember
    {
        $crew = CrewMember::factory()->create(['is_active' => false, 'id_number' => 'KTP-123'] + $extra);
        DB::table('crew_members')->where('id', $crew->id)->update(['updated_at' => now()->subDays($daysAgo)]);

        return $crew;
    }

    private function erpRunRow(string $id): ?object
    {
        return DB::table('erp_sync_runs')->where('id', $id)->first();
    }

    private function erpRun(int $daysAgo): string
    {
        DB::table('erp_connections')->insertOrIgnore(['id' => (string) Str::uuid(), 'system' => 'ERP-R', 'base_url' => 'https://erp.example.test', 'auth_type' => 'bearer']);
        DB::table('erp_sync_runs')->insert(['id' => $id = (string) Str::uuid(), 'system' => 'ERP-R', 'trigger' => 'schedule', 'status' => 'succeeded',
            'started_at' => now()->subDays($daysAgo), 'finished_at' => now()->subDays($daysAgo)]);

        return $id;
    }

    public function test_past_horizon_deleted(): void
    {
        $this->policy('crew_pii_days', 365);
        $this->policy('erp_runs_days', 180);
        $old = $this->leaver(400);
        $oldRun = $this->erpRun(200);

        $this->assertSame(0, Artisan::call('dms:retention-prune'));

        $row = DB::table('crew_members')->where('id', $old->id)->first();
        $this->assertNull($row->license_no);
        $this->assertNull($row->id_number);
        $this->assertNull($row->phone);
        $this->assertSame('Former crew member', $row->name);
        $this->assertNull($this->erpRunRow($oldRun));
        $audit = DB::table('audit_logs')->where('action', 'retention.crew_pii_erased')->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('KTP-123', (string) $audit->after);
    }

    public function test_inside_horizon_kept(): void
    {
        $this->policy('crew_pii_days', 365);
        $this->policy('erp_runs_days', 180);
        $recent = $this->leaver(100, ['license_no' => 'SIM-1']);
        $active = CrewMember::factory()->create(['is_active' => true]);
        DB::table('crew_members')->where('id', $active->id)->update(['updated_at' => now()->subDays(900)]);
        $run = $this->erpRun(100);

        Artisan::call('dms:retention-prune');

        $this->assertNotNull(DB::table('crew_members')->where('id', $recent->id)->value('phone'));
        $this->assertSame('SIM-1', $recent->fresh()->license_no);
        $this->assertNotNull(DB::table('crew_members')->where('id', $active->id)->value('phone'), 'active crew is never erased');
        $this->assertNotNull($this->erpRunRow($run));
    }

    public function test_unset_policy_deletes_nothing(): void
    {
        $old = $this->leaver(2000);
        $run = $this->erpRun(2000);
        // invalid values are "no policy" too
        $this->policy('erp_runs_days', 0);
        $this->policy('crew_pii_days', -5);

        $this->assertSame(0, Artisan::call('dms:retention-prune'));

        $this->assertNotNull(DB::table('crew_members')->where('id', $old->id)->value('phone'));
        $this->assertNotNull($this->erpRunRow($run));
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'like', 'retention.%')->count());
    }

    public function test_jobs_are_scheduled(): void
    {
        Artisan::call('schedule:list');
        $out = Artisan::output();
        $this->assertStringContainsString('sanctum:prune-expired --hours=168', $out);
        $this->assertStringContainsString('dms:retention-prune', $out);
    }

    public function test_log_rotation_settings(): void
    {
        $this->assertSame(90, (int) config('logging.channels.daily.max_files'));
        $this->assertSame(180, (int) config('logging.channels.security_file.max_files'));
        $this->assertSame(['security_file'], config('logging.channels.security.channels')); // T086-02: stack; production image sets stderr
    }
}
