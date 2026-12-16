<?php

namespace Tests\Feature;

use App\Console\Commands\Migration015Rollback;
use App\Domain\Requests\Models\DistributionRequest;
use App\Support\OperatorIdentity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

/** T-042: data migration 015 (submitted, emergency, legacy urgent) and its log-based rollback, both engines. */
#[Group('pg-owner')]
class RequestDataMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_150000_015_request_data_migration.php');
    }

    /** A legacy-shaped request (old code wrote status `submitted`, is_emergency and emergency_reason). */
    private function legacy(array $attributes = []): string
    {
        return DistributionRequest::factory()->create($attributes + ['status' => 'validated'])->id;
    }

    private function row(string $id): object
    {
        return DB::table('distribution_requests')->where('id', $id)->first();
    }

    private function logRows(?string $field = null): Collection
    {
        return DB::table('data_migration_log')->where('migration', $this->migration()::NAME)
            ->when($field, fn ($q) => $q->where('field', $field))->get();
    }

    private function auditRows(string $action = 'request.migrated'): Collection
    {
        return DB::table('audit_logs')->where('action', $action)->get();
    }

    /** @return array<string, array<int, object>> stable snapshot of the tables the migration touches */
    private function snapshot(): array
    {
        return [
            'requests' => DB::table('distribution_requests')->orderBy('id')->get()->all(),
            'log' => DB::table('data_migration_log')->orderBy('id')->get()->all(),
            'audit' => DB::table('audit_logs')->orderBy('id')->get()->all(),
        ];
    }

    private function runRollback(array $args = ['--force' => true, '--reason' => 'test rollback'], bool $maintenance = true): array
    {
        if ($maintenance) {
            Artisan::call('down');
        }
        try {
            $exit = Artisan::call('dms:migration-015-rollback', $args);
            $output = Artisan::output();
        } finally {
            if ($maintenance) {
                Artisan::call('up');
            }
        }

        return ['exit' => $exit, 'output' => $output];
    }

    public function test_submitted_to_in_review(): void
    {
        $submitted = $this->legacy(['status' => 'submitted', 'requested_priority' => 'high', 'priority' => 'high']);
        $other = $this->legacy(['status' => 'validated']);
        $draft = $this->legacy(['status' => 'revision']);
        $submittedAt = $this->row($submitted)->submitted_at;

        $counts = $this->migration()->migrate();

        $this->assertSame(1, $counts['status']);
        $this->assertSame('in_review', $this->row($submitted)->status);
        $this->assertSame('validated', $this->row($other)->status);
        $this->assertSame('revision', $this->row($draft)->status);
        $this->assertSame('high', $this->row($submitted)->requested_priority);
        $this->assertSame($submittedAt, $this->row($submitted)->submitted_at);

        $log = $this->logRows('status');
        $this->assertCount(1, $log);
        $this->assertSame($submitted, $log[0]->entity_id);
        $this->assertSame('distribution_request', $log[0]->entity_type);
        $this->assertSame(['status' => 'submitted'], json_decode($log[0]->old_value, true));
        $this->assertSame(['status' => 'in_review'], json_decode($log[0]->new_value, true));
        $this->assertNull($log[0]->rolled_back_at);
    }

    public function test_emergency_to_urgent_reason_rules(): void
    {
        $long = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'requested_priority' => 'normal', 'emergency_reason' => "  Pelanggan menunggu kiriman tabung  \n"]);
        $edge10 = $this->legacy(['is_emergency' => true, 'priority' => 'high', 'emergency_reason' => '0123456789']);
        $short9 = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => ' 012345678 ']);
        $short = $this->legacy(['is_emergency' => true, 'priority' => 'low', 'emergency_reason' => 'ab']);
        $empty = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => '']);
        $blank = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => " \t "]);
        $null = $this->legacy(['is_emergency' => true, 'priority' => 'urgent', 'emergency_reason' => null]);
        $multiShort = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'ééééé']); // 5 characters, 10 bytes
        $multiTen = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'éééééééééé']);
        $spaced = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'a'.str_repeat(' ', 600).'z']);
        $plain = $this->legacy(['is_emergency' => false, 'priority' => 'normal', 'emergency_reason' => null]);

        $counts = $this->migration()->migrate();

        $this->assertSame(10, $counts['emergency']);
        $expected = [
            $long => 'Pelanggan menunggu kiriman tabung',
            $edge10 => '0123456789',
            $short9 => '[migrasi] 012345678',
            $short => '[migrasi] ab',
            $empty => '[migrasi] emergency tanpa alasan',
            $blank => '[migrasi] emergency tanpa alasan',
            $null => '[migrasi] emergency tanpa alasan',
            $multiShort => '[migrasi] ééééé',
            $multiTen => 'éééééééééé',
            $spaced => '[migrasi] a', // the 500 cut leaves "a" plus blanks: re-trimmed, then prefixed
        ];
        foreach ($expected as $id => $reason) {
            $row = $this->row($id);
            $this->assertSame($reason, $row->urgent_reason);
            $this->assertSame('urgent', $row->priority);
            $this->assertTrue((bool) $row->is_emergency, 'is_emergency is kept');
            $this->assertGreaterThanOrEqual(10, mb_strlen(trim($reason)), 'must satisfy the PostgreSQL length CHECK');
        }
        $this->assertSame('normal', $this->row($long)->requested_priority);
        $this->assertSame("  Pelanggan menunggu kiriman tabung  \n", $this->row($long)->emergency_reason, 'emergency_reason is kept as it was');
        $this->assertSame('normal', $this->row($plain)->priority);
        $this->assertNull($this->row($plain)->urgent_reason);

        $oldPriority = $this->logRows('priority')->keyBy('entity_id')->map(fn ($l) => json_decode($l->old_value, true)['priority']);
        $this->assertSame(['normal', 'high', 'normal', 'low', 'normal', 'normal', 'urgent'], array_values([$oldPriority[$long], $oldPriority[$edge10], $oldPriority[$short9], $oldPriority[$short], $oldPriority[$empty], $oldPriority[$blank], $oldPriority[$null]]));
        $this->assertCount(10, $this->logRows('urgent_reason'));
    }

    public function test_long_reason_cut_to_500_original_logged(): void
    {
        $original = str_repeat('é', 600); // multi-byte: the cut is by characters, as the PostgreSQL CHECK counts them
        $id = $this->legacy(['is_emergency' => true, 'emergency_reason' => $original]);

        $this->migration()->migrate();

        $this->assertSame(500, mb_strlen($this->row($id)->urgent_reason));
        $this->assertSame(str_repeat('é', 500), $this->row($id)->urgent_reason);
        $log = $this->logRows('urgent_reason')->firstWhere('entity_id', $id);
        $this->assertSame(['emergency_reason' => $original], json_decode($log->old_value, true), 'the full original stays in the log');
        $this->assertSame(500, mb_strlen(json_decode($log->new_value, true)['urgent_reason']));
    }

    public function test_legacy_urgent_gets_placeholder(): void
    {
        $open = $this->legacy(['priority' => 'urgent', 'status' => 'validated', 'urgent_reason' => null]);
        $planned = $this->legacy(['priority' => 'urgent', 'status' => 'planned', 'urgent_reason' => null]);
        $hasReason = $this->legacy(['priority' => 'urgent', 'status' => 'validated', 'urgent_reason' => 'Sudah ada alasan lengkap']);
        $high = $this->legacy(['priority' => 'high', 'status' => 'validated']);

        $counts = $this->migration()->migrate();

        $this->assertSame(2, $counts['legacy_urgent']);
        $this->assertSame('[migrasi] urgent tanpa alasan', $this->row($open)->urgent_reason);
        $this->assertSame('[migrasi] urgent tanpa alasan', $this->row($planned)->urgent_reason);
        $this->assertSame('Sudah ada alasan lengkap', $this->row($hasReason)->urgent_reason);
        $this->assertNull($this->row($high)->urgent_reason);
        $this->assertSame('urgent', $this->row($open)->priority);

        $log = $this->logRows('urgent_reason_legacy');
        $this->assertEqualsCanonicalizing([$open, $planned], $log->pluck('entity_id')->all());
        $this->assertSame(['urgent_reason' => null], json_decode($log[0]->old_value, true));
    }

    public function test_closed_requests_untouched(): void
    {
        $ids = [];
        foreach (['closed', 'cancelled', 'rejected'] as $status) {
            $ids[$status] = $this->legacy(['status' => $status, 'priority' => 'urgent', 'urgent_reason' => null]);
        }
        $before = array_map(fn ($id) => (array) $this->row($id), $ids);

        $counts = $this->migration()->migrate();

        $this->assertSame(0, $counts['requests']);
        foreach ($ids as $status => $id) {
            $this->assertEquals($before[$status], (array) $this->row($id), "{$status} urgent request stays as it was");
        }
        $this->assertCount(0, $this->logRows());
        $this->assertCount(0, $this->auditRows());
    }

    public function test_emergency_flag_is_migrated_whatever_the_status(): void
    {
        // DATABASE-SCHEMA 13.2 rule 2 has no status filter (rule 3 has): a closed emergency request still gets its reason.
        $id = $this->legacy(['status' => 'closed', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Banjir di lokasi proyek']);

        $this->migration()->migrate();

        $this->assertSame('urgent', $this->row($id)->priority);
        $this->assertSame('Banjir di lokasi proyek', $this->row($id)->urgent_reason);
        $this->assertSame('closed', $this->row($id)->status);
    }

    public function test_rerun_is_noop(): void
    {
        $this->legacy(['status' => 'submitted', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'x']);
        $this->legacy(['status' => 'validated', 'priority' => 'urgent']);
        $this->legacy(['status' => 'submitted']);

        $first = $this->migration()->migrate();
        $after = $this->snapshot();
        $second = $this->migration()->migrate();

        $this->assertSame(3, $first['requests']);
        $this->assertSame(['requests' => 0, 'status' => 0, 'emergency' => 0, 'legacy_urgent' => 0], $second);
        $this->assertEquals($after, $this->snapshot());
    }

    public function test_noop_on_empty_database(): void
    {
        $this->assertSame(['requests' => 0, 'status' => 0, 'emergency' => 0, 'legacy_urgent' => 0], $this->migration()->migrate());
        $this->assertCount(0, DB::table('data_migration_log')->get());
    }

    public function test_audit_row_per_change(): void
    {
        $both = $this->legacy(['status' => 'submitted', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Rahasia: nama pelanggan Budi']);
        $statusOnly = $this->legacy(['status' => 'submitted']);
        $legacy = $this->legacy(['priority' => 'urgent']);
        $untouched = $this->legacy(['status' => 'validated']);

        $this->migration()->migrate();

        $audit = $this->auditRows()->keyBy('entity_id');
        $this->assertCount(3, $audit, 'one row per changed request, none for the untouched one');
        $this->assertFalse($audit->has($untouched));
        $this->assertSame('distribution_request', $audit[$both]->entity_type);
        $this->assertNull($audit[$both]->actor_user_id);
        $after = json_decode($audit[$both]->after, true);
        $this->assertSame('in_review', $after['status']);
        $this->assertSame('migrated: dept approval removed', $after['note']);
        $this->assertSame('urgent', $after['priority']);
        $this->assertSame('submitted', json_decode($audit[$both]->before, true)['status']);
        $this->assertSame('migrated: dept approval removed', json_decode($audit[$statusOnly]->after, true)['note']);
        $this->assertArrayNotHasKey('status', json_decode($audit[$legacy]->after, true));
        foreach ($audit as $row) {
            $this->assertStringNotContainsString('Budi', $row->before.$row->after, 'no reason text in the audit row');
        }
    }

    public function test_chunks_cross_the_chunk_size_and_rerun_is_noop(): void
    {
        $ids = [];
        for ($i = 0; $i < 450; $i++) {
            $ids[] = match ($i % 3) {
                0 => $this->legacy(['status' => 'submitted']),
                1 => $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => sprintf('Alasan darurat nomor %04d', $i)]),
                2 => $this->legacy(['priority' => 'urgent']),
            };
        }

        $counts = $this->migration()->migrate();

        $this->assertSame(['requests' => 450, 'status' => 150, 'emergency' => 150, 'legacy_urgent' => 150], $counts);
        $this->assertCount(150, $this->logRows('status'));
        $this->assertCount(150, $this->logRows('priority'));
        $this->assertCount(150, $this->logRows('urgent_reason'));
        $this->assertCount(150, $this->logRows('urgent_reason_legacy'));
        $this->assertCount(450, $this->auditRows());
        $this->assertSame(0, DB::table('distribution_requests')->where('status', 'submitted')->count());
        $this->assertSame(0, DB::table('distribution_requests')->where('priority', 'urgent')->whereNull('urgent_reason')->count());
        $this->assertSame(0, $this->migration()->migrate()['requests']);
    }

    public function test_refuses_in_production_unless_in_maintenance_mode(): void
    {
        $id = $this->legacy(['status' => 'submitted']);
        $this->app['env'] = 'production';

        try {
            $this->migration()->migrate();
            $this->fail('must refuse outside maintenance mode');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('maintenance mode', $e->getMessage());
        }
        $this->assertSame('submitted', $this->row($id)->status);
        $this->assertCount(0, $this->logRows());

        // With nothing to migrate the guard stays out of the way.
        $this->app['env'] = 'testing';
        $this->migration()->migrate();
        $this->app['env'] = 'production';
        $this->assertSame(0, $this->migration()->migrate()['requests']);
    }

    public function test_down_refuses_while_the_log_is_live(): void
    {
        $this->legacy(['status' => 'submitted']);
        $this->migration()->migrate();

        try {
            $this->migration()->down();
            $this->fail('down() must refuse while live 015 rows exist');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('dms:migration-015-rollback', $e->getMessage());
        }

        $this->runRollback();
        $this->migration()->down(); // no live rows left: allowed (data only, changes nothing)
        $this->assertSame('submitted', DB::table('distribution_requests')->value('status'));
    }

    public function test_migrate_rollback_migrate(): void
    {
        $submitted = $this->legacy(['status' => 'submitted', 'priority' => 'high']);
        $emergency = $this->legacy(['status' => 'validated', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Gudang kebanjiran, butuh pindah']);
        $urgent = $this->legacy(['status' => 'validated', 'priority' => 'urgent']);
        $original = array_map(fn ($id) => (array) $this->row($id), [$submitted, $emergency, $urgent]);

        $this->migration()->migrate();
        $migrated = array_map(fn ($id) => (array) $this->row($id), [$submitted, $emergency, $urgent]);
        $this->runRollback();
        $this->assertEquals($original, array_map(fn ($id) => (array) $this->row($id), [$submitted, $emergency, $urgent]));
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count());

        $second = $this->migration()->migrate();
        $this->assertSame(3, $second['requests']);
        $this->assertEquals($migrated, array_map(fn ($id) => (array) $this->row($id), [$submitted, $emergency, $urgent]));
        $this->assertSame(0, $this->logRows()->whereNotNull('rolled_back_at')->count(), 'rolled-back log rows are revived');
        $this->assertSame(4, $this->logRows()->count(), 'no duplicate log rows: status, priority+reason, legacy reason');
        $this->runRollback();
        $this->assertEquals($original, array_map(fn ($id) => (array) $this->row($id), [$submitted, $emergency, $urgent]));
    }

    public function test_rerun_after_rollback_logs_the_state_it_found(): void
    {
        $id = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Alasan asli yang cukup panjang']);
        $this->migration()->migrate();
        $this->runRollback();
        DB::table('distribution_requests')->where('id', $id)->update(['priority' => 'high']); // changed while rolled back

        $this->migration()->migrate();

        $log = $this->logRows('priority')->firstWhere('entity_id', $id);
        $this->assertSame(['priority' => 'high'], json_decode($log->old_value, true), 'a revived row logs the priority found now');
        $this->assertNull($log->rolled_back_at);
        $this->runRollback();
        $this->assertSame('high', $this->row($id)->priority);
    }

    public function test_rollback_restores_unchanged_rows(): void
    {
        $submitted = $this->legacy(['status' => 'submitted']);
        $emergency = $this->legacy(['is_emergency' => true, 'priority' => 'low', 'emergency_reason' => 'ab']);
        $legacy = $this->legacy(['priority' => 'urgent']);
        $alreadyUrgent = $this->legacy(['is_emergency' => true, 'priority' => 'urgent', 'emergency_reason' => 'Sudah urgent sebelum migrasi']);
        $other = $this->legacy(['status' => 'validated']);
        $original = array_map(fn ($id) => (array) $this->row($id), [$submitted, $emergency, $legacy, $alreadyUrgent, $other]);
        $this->migration()->migrate();

        $result = $this->runRollback();

        $this->assertSame(0, $result['exit']);
        $this->assertStringContainsString('Restored', $result['output']);
        $this->assertEquals($original, array_map(fn ($id) => (array) $this->row($id), [$submitted, $emergency, $legacy, $alreadyUrgent, $other]));
        $this->assertCount(6, $this->logRows());
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count(), 'every log row is stamped');
        $this->assertCount(4, $this->auditRows('request.migration_reverted'));
        $summary = DB::table('audit_logs')->where('action', 'migration.015.rollback')->get();
        $this->assertCount(1, $summary);
        $after = json_decode($summary[0]->after, true);
        $this->assertSame(6, $after['log_rows']);
        $this->assertSame(5, $after['fields_restored'], 'a priority the migration did not change is not counted as restored');
        $this->assertSame(0, $after['fields_skipped']);
        foreach (['operator', 'host', 'forced', 'reason', 'env', 'db_user'] as $key) {
            $this->assertArrayHasKey($key, $after);
        }
        $this->assertSame('test rollback', $after['reason']);
        $this->assertTrue($after['forced']);

        $again = $this->runRollback();
        $this->assertStringContainsString('Nothing to roll back', $again['output']);
        $this->assertCount(1, DB::table('audit_logs')->where('action', 'migration.015.rollback')->get());
    }

    public function test_rollback_reports_moved_on_rows(): void
    {
        $validated = $this->legacy(['status' => 'submitted', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Alasan asli yang cukup panjang']);
        $repriced = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Alasan asli yang cukup panjang']);
        $edited = $this->legacy(['priority' => 'urgent']);
        $untouched = $this->legacy(['status' => 'submitted']);
        $this->migration()->migrate();

        // Later work after the migration.
        DB::table('distribution_requests')->where('id', $validated)->update(['status' => 'validated']);
        DB::table('distribution_requests')->where('id', $repriced)->update(['priority' => 'high']);
        DB::table('distribution_requests')->where('id', $edited)->update(['urgent_reason' => 'Diubah oleh Admin Distribusi']);

        $result = $this->runRollback();

        $this->assertStringContainsString("Request {$validated} field status left alone: status is validated now, not in_review", $result['output']);
        $this->assertStringContainsString("Request {$repriced} field priority left alone", $result['output']);
        $this->assertStringContainsString("Request {$edited} field urgent_reason_legacy left alone", $result['output']);

        $this->assertSame('validated', $this->row($validated)->status, 'a validated request cannot go back');
        $this->assertNull($this->row($validated)->urgent_reason, 'the unchanged fields of that request are still restored');
        $this->assertSame('normal', $this->row($validated)->priority);
        $this->assertSame('high', $this->row($repriced)->priority, 're-priced since: left alone');
        $this->assertNull($this->row($repriced)->urgent_reason, 'its reason was unchanged and is restored');
        $this->assertSame('Diubah oleh Admin Distribusi', $this->row($edited)->urgent_reason);
        $this->assertSame('submitted', $this->row($untouched)->status);
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count(), 'skipped rows are stamped too (010 down)');

        $summary = json_decode(DB::table('audit_logs')->where('action', 'migration.015.rollback')->value('after'), true);
        $this->assertSame(3, $summary['fields_skipped']);
    }

    public function test_rollback_chunks_by_request(): void
    {
        $ids = [];
        for ($i = 0; $i < 7; $i++) {
            $ids[] = $this->legacy(['status' => 'submitted', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => sprintf('Alasan darurat nomor %04d', $i)]);
        }
        $this->migration()->migrate();
        $this->assertCount(21, $this->logRows());

        $command = new Migration015Rollback;
        $command->chunkSize = 2;
        $report = $command->rollback('chunk test');

        $this->assertSame(21, $report['log_rows']);
        $this->assertSame(21, $report['fields_restored']);
        $this->assertSame(7, $report['requests_restored']);
        $this->assertCount(7, $this->auditRows('request.migration_reverted'), 'one audit row per request even across chunks');
        $this->assertSame(0, DB::table('distribution_requests')->where('status', 'in_review')->count());
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count());
    }

    public function test_rollback_needs_maintenance_mode_and_a_reason(): void
    {
        $id = $this->legacy(['status' => 'submitted']);
        $this->migration()->migrate();

        $noMaintenance = $this->runRollback(['--force' => true, '--reason' => 'x'], maintenance: false);
        $this->assertSame(1, $noMaintenance['exit']);
        $this->assertStringContainsString('maintenance mode', $noMaintenance['output']);

        $noReason = $this->runRollback(['--force' => true]);
        $this->assertSame(1, $noReason['exit']);
        $this->assertStringContainsString('--reason is required', $noReason['output']);

        $this->assertSame('in_review', $this->row($id)->status);
        $this->assertSame(0, $this->logRows()->whereNotNull('rolled_back_at')->count());
        $this->assertCount(0, DB::table('audit_logs')->where('action', 'migration.015.rollback')->get());
    }

    public function test_rollback_without_force_can_be_declined(): void
    {
        $id = $this->legacy(['status' => 'submitted']);
        $this->migration()->migrate();
        Artisan::call('down');
        try {
            $this->artisan('dms:migration-015-rollback', ['--reason' => 'declined'])->expectsConfirmation('Roll back data migration 015 (request status, priority and urgent reason)?', 'no')->assertFailed();
        } finally {
            Artisan::call('up');
        }

        $this->assertSame('in_review', $this->row($id)->status);
        $this->assertSame(0, $this->logRows()->whereNotNull('rolled_back_at')->count());
    }

    public function test_short_update_fails_the_whole_run_and_applies_nothing(): void
    {
        $first = $this->legacy(['status' => 'validated', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Alasan darurat yang cukup panjang']);
        $second = $this->legacy(['status' => 'submitted']);
        // The status UPDATE silently changes 0 rows, as a concurrent edit would make it.
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared("CREATE FUNCTION t042_skip() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN IF OLD.status = 'submitted' THEN RETURN NULL; END IF; RETURN NEW; END \$\$");
            DB::unprepared('CREATE TRIGGER t042_ignore BEFORE UPDATE ON distribution_requests FOR EACH ROW EXECUTE FUNCTION t042_skip()');
        } else {
            DB::unprepared("CREATE TRIGGER t042_ignore BEFORE UPDATE ON distribution_requests WHEN OLD.status = 'submitted' BEGIN SELECT RAISE(IGNORE); END");
        }
        $before = $this->snapshot();

        try {
            $this->migration()->migrate();
            $this->fail('a short update must abort the run');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString("rule 'status' changed 0 of 1 rows", $e->getMessage());
        }

        $this->assertEquals($before, $this->snapshot(), 'request, log and audit rows are exactly as before');
        $this->assertSame('submitted', $this->row($second)->status);
        $this->assertNull($this->row($first)->urgent_reason);
        $this->assertCount(0, $this->logRows());
    }

    public function test_guard_applies_to_every_environment_except_local_and_testing(): void
    {
        $this->legacy(['status' => 'submitted']);
        $this->app['env'] = 'staging';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('maintenance mode');
        $this->migration()->migrate();
    }

    public function test_forward_run_writes_one_run_audit_row(): void
    {
        $this->legacy(['status' => 'submitted']);
        $this->legacy(['priority' => 'urgent']);

        $this->migration()->migrate();
        $this->migration()->migrate(); // no-op: no second run row

        $runs = $this->auditRows('migration.015.run');
        $this->assertCount(1, $runs);
        $after = json_decode($runs[0]->after, true);
        $this->assertSame(2, $after['requests']);
        $this->assertSame(1, $after['status']);
        $this->assertSame(1, $after['legacy_urgent']);
        foreach (['operator', 'host', 'env', 'maintenance', 'db_user'] as $key) {
            $this->assertArrayHasKey($key, $after);
        }
        $this->assertNotSame('', $after['operator']);
    }

    public function test_submitted_and_legacy_urgent_in_one_row(): void
    {
        $id = $this->legacy(['status' => 'submitted', 'priority' => 'urgent', 'urgent_reason' => null]);

        $counts = $this->migration()->migrate();

        $this->assertSame(['requests' => 1, 'status' => 1, 'emergency' => 0, 'legacy_urgent' => 1], $counts);
        $this->assertSame('in_review', $this->row($id)->status);
        $this->assertSame('[migrasi] urgent tanpa alasan', $this->row($id)->urgent_reason);
        $this->assertCount(1, $this->auditRows());
        $this->runRollback();
        $this->assertSame('submitted', $this->row($id)->status);
        $this->assertNull($this->row($id)->urgent_reason);
    }

    public function test_a_live_log_row_keeps_its_original_old_value(): void
    {
        $id = $this->legacy(['is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Alasan asli yang cukup panjang']);
        $this->migration()->migrate();
        // Someone clears the reason by hand without the rollback procedure: the log row is still live.
        DB::table('distribution_requests')->where('id', $id)->update(['urgent_reason' => null, 'priority' => 'high']);

        $this->migration()->migrate();

        $priority = $this->logRows('priority')->firstWhere('entity_id', $id);
        $this->assertSame(['priority' => 'normal'], json_decode($priority->old_value, true), 'the original priority stays');
        $this->assertSame(2, $this->logRows()->where('entity_id', $id)->count(), 'no duplicate log rows');
        $this->assertNull($priority->rolled_back_at);
        $this->runRollback();
        $this->assertSame('normal', $this->row($id)->priority);
    }

    public function test_rollback_skips_a_deleted_request_and_an_unknown_log_field(): void
    {
        $gone = $this->legacy(['status' => 'submitted']);
        $kept = $this->legacy(['status' => 'submitted']);
        $this->migration()->migrate();
        DB::table('distribution_requests')->where('id', $gone)->delete();
        DB::table('data_migration_log')->insert([
            'id' => (string) Str::uuid(), 'migration' => $this->migration()::NAME, 'entity_type' => 'distribution_request',
            'entity_id' => $kept, 'field' => 'bogus', 'old_value' => null, 'new_value' => null, 'migrated_at' => now(), 'rolled_back_at' => null,
        ]);

        $result = $this->runRollback();

        $this->assertStringContainsString("Request {$gone} field status left alone: the request no longer exists", $result['output']);
        $this->assertStringContainsString("Request {$kept} field bogus left alone: unknown log field bogus", $result['output']);
        $this->assertSame('submitted', $this->row($kept)->status);
        $this->assertSame(0, $this->logRows()->whereNull('rolled_back_at')->count());
    }

    public function test_rollback_audit_names_the_operator_the_skipped_list_and_links_the_requests(): void
    {
        $moved = $this->legacy(['status' => 'submitted', 'is_emergency' => true, 'priority' => 'normal', 'emergency_reason' => 'Alasan asli yang cukup panjang']);
        $this->migration()->migrate();
        DB::table('distribution_requests')->where('id', $moved)->update(['status' => 'validated']);

        $this->runRollback(['--force' => true, '--reason' => 'rehearsal']);

        $run = DB::table('audit_logs')->where('action', 'migration.015.rollback')->first();
        $after = json_decode($run->after, true);
        $this->assertNotSame('', $after['operator']);
        $this->assertSame([['request_id' => $moved, 'field' => 'status', 'reason' => 'status is validated now, not in_review']], $after['skipped']);
        $this->assertFalse($after['skipped_truncated']);
        $reverted = $this->auditRows('request.migration_reverted');
        $this->assertCount(1, $reverted);
        $this->assertSame($run->id, json_decode($reverted[0]->after, true)['run_id']);
    }

    public function test_rollback_audit_caps_the_skipped_list(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->legacy(['status' => 'submitted']);
        }
        $this->migration()->migrate();
        DB::table('distribution_requests')->update(['status' => 'validated']);

        $command = new Migration015Rollback;
        $command->maxSkippedAudited = 2;
        $report = $command->rollback('cap');

        $this->assertCount(3, $report['skipped']);
        $after = json_decode(DB::table('audit_logs')->where('action', 'migration.015.rollback')->value('after'), true);
        $this->assertCount(2, $after['skipped']);
        $this->assertTrue($after['skipped_truncated']);
    }

    public function test_reason_is_capped_and_control_characters_are_refused(): void
    {
        $id = $this->legacy(['status' => 'submitted']);
        $this->migration()->migrate();

        foreach ([str_repeat('x', 501), "line\nbreak", "tab\there", "nul\0byte"] as $reason) {
            $result = $this->runRollback(['--force' => true, '--reason' => $reason]);
            $this->assertSame(1, $result['exit']);
            $this->assertStringContainsString('--reason must be at most 500 characters', $result['output']);
        }
        $this->assertSame('in_review', $this->row($id)->status);

        $this->assertSame(0, $this->runRollback(['--force' => true, '--reason' => str_repeat('x', 500)])['exit']);
    }

    public function test_the_operator_is_never_empty(): void
    {
        $this->assertNotSame('', OperatorIdentity::name());
    }

    public function test_command_and_migration_use_the_same_log_name(): void
    {
        $this->assertSame($this->migration()::NAME, Migration015Rollback::MIGRATION);
    }
}
