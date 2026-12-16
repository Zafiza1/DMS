<?php

namespace Tests\Feature;

use App\Domain\Identity\Cutover\CutoverRefused;
use App\Domain\Identity\Cutover\RoleCutover;
use App\Domain\Identity\Cutover\RoleCutoverSignoff;
use App\Domain\Identity\Cutover\SignedList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\CutoverScenario;
use Tests\TestCase;

/** T-054 F2: `dms:role-cutover-signoff` creates the batch, records both sign-offs and binds the signed list by SHA-256. */
#[Group('pg-owner')]
class RoleCutoverSignoffTest extends TestCase
{
    use CutoverScenario, RefreshDatabase;

    private const NEW = 'cr-0001-signoff';

    private function signoff(?array $list = null, string $manager = 'mgr1@dms.test', string $super = 'adminA@dms.test'): array
    {
        return app(RoleCutoverSignoff::class)->run(self::NEW, $manager, $super, $list ?? $this->signedList());
    }

    public function test_signoff_creates_the_batch_and_cutover_then_runs_end_to_end(): void
    {
        $this->buildScenario();
        $r = $this->signoff();

        $batch = DB::table('role_migration_batches')->where('label', self::NEW)->first();
        $this->assertSame('taken', $batch->status);
        $this->assertSame($this->u['mgr1']->id, $batch->signed_off_by_manager);
        $this->assertSame($this->u['adminA']->id, $batch->signed_off_by_super_admin);
        $this->assertNotNull($batch->signed_off_at);
        $this->assertSame(SignedList::hash($this->signedList()), $r['sha256']);
        $this->assertSame($r['sha256'], json_decode($batch->notes, true)['signed_list_sha256']);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'migration.role_signoff')->where('entity_id', $batch->id)->count());

        app(RoleCutover::class)->run(self::NEW, ['adminB@dms.test', 'adminA@dms.test']);
        $this->assertSame('applied', DB::table('role_migration_batches')->where('label', self::NEW)->value('status'));
    }

    public function test_cutover_refuses_a_different_list_after_signoff(): void
    {
        $this->buildScenario();
        $this->signoff();

        $this->expectException(CutoverRefused::class);
        $this->expectExceptionMessage('SHA-256 mismatch');
        app(RoleCutover::class)->run(self::NEW, ['adminA@dms.test', 'adminB@dms.test', 'adminC@dms.test']);
    }

    public function test_signoff_refusals_change_nothing(): void
    {
        $this->buildScenario();
        $cases = [
            'same person' => [fn () => $this->signoff(manager: 'adminA@dms.test'), 'different people'],
            'manager is not a manager' => [fn () => $this->signoff(manager: 'driver1@dms.test'), 'not a Manager'],
            'signer not on list' => [fn () => $this->signoff(['adminB@dms.test', 'adminC@dms.test']), 'on the signed list'],
            'list user not an admin' => [fn () => $this->signoff(['adminA@dms.test', 'driver1@dms.test']), 'does not hold the admin'],
            'empty list' => [fn () => $this->signoff([]), 'empty'],
            'unknown email' => [fn () => $this->signoff(['adminA@dms.test', 'ghost@dms.test']), 'does not exist'],
        ];
        foreach ($cases as $name => [$fn, $needle]) {
            $before = DB::table('role_migration_batches')->count();
            try {
                $fn();
                $this->fail($name.' must be refused');
            } catch (CutoverRefused $e) {
                $this->assertStringContainsString($needle, $e->getMessage(), $name);
            }
            $this->assertSame($before, DB::table('role_migration_batches')->count(), $name);
        }
    }

    public function test_signoff_twice_is_refused(): void
    {
        $this->buildScenario();
        $this->signoff();

        $this->expectException(CutoverRefused::class);
        $this->expectExceptionMessage('already signed off');
        $this->signoff();
    }

    public function test_command_signs_off(): void
    {
        $this->buildScenario();
        $this->artisan('dms:role-cutover-signoff', ['--batch' => self::NEW, '--manager' => 'mgr1@dms.test', '--super-admin' => 'adminA@dms.test', '--super-admins' => implode(',', $this->signedList())])
            ->expectsOutputToContain(SignedList::hash($this->signedList()))->assertExitCode(0);
        $this->artisan('dms:role-cutover-signoff', ['--batch' => self::NEW, '--manager' => 'mgr1@dms.test', '--super-admin' => 'adminA@dms.test', '--super-admins' => implode(',', $this->signedList())])
            ->expectsOutputToContain('already signed off')->assertExitCode(1);
    }
}
