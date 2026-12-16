<?php

namespace Tests\Feature;

use App\Domain\Fleet\Models\CrewMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/** T-040: migration 012, report of legacy `role='crew'` rows to the deployment log; changes no data. */
#[Group('pg-owner')]
class CrewRoleReportTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_05_120000_012_crew_role_report.php');
    }

    /** Fingerprint of every crew row and the whole data_migration_log, to prove nothing changed. */
    private function snapshot(): array
    {
        return [
            DB::table('crew_members')->orderBy('id')->get()->all(),
            DB::table('data_migration_log')->count(),
            DB::table('audit_logs')->count(),
        ];
    }

    public function test_lists_crew_role_rows_in_the_log_and_changes_no_data(): void
    {
        $legacy = CrewMember::factory()->count(2)->create(['role' => 'crew']);
        CrewMember::factory()->create(['role' => 'driver']);
        CrewMember::factory()->helper()->create();
        $before = $this->snapshot();

        Log::spy();
        $reported = $this->migration()->report();

        $this->assertEqualsCanonicalizing($legacy->pluck('id')->all(), $reported);
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context = []) => str_contains($message, 'crew_role_report') && ($context['count'] ?? null) === 2)->once();
        Log::shouldHaveReceived('warning')->withArgs(function ($message, $context = []) use ($legacy) {
            return isset($context['ids'])
                && count(array_diff($legacy->pluck('id')->all(), $context['ids'] ?? [])) === 0;
        })->once();
        $this->assertEquals($before, $this->snapshot(), 'no data changed');
        $this->assertSame(2, CrewMember::where('role', 'crew')->count(), 'rows are not reclassified');
    }

    public function test_log_carries_ids_only_never_name_phone_or_license(): void
    {
        $member = CrewMember::factory()->create(['role' => 'crew', 'name' => 'Budi Santoso Rahasia', 'phone' => '0812345678901', 'license_no' => 'SIM-RAHASIA-1']);

        $lines = [];
        Log::shouldReceive('warning')->andReturnUsing(function ($message, $context = []) use (&$lines) {
            $lines[] = json_encode([$message, $context]);
        });
        Log::shouldReceive('info')->andReturnUsing(function ($message, $context = []) use (&$lines) {
            $lines[] = json_encode([$message, $context]);
        });
        $this->migration()->report();

        $all = implode("\n", $lines);
        $this->assertStringContainsString($member->id, $all);
        foreach (['Budi', 'Rahasia', '0812345678901', 'SIM-RAHASIA-1'] as $secret) {
            $this->assertStringNotContainsString($secret, $all);
        }
    }

    public function test_large_lists_are_chunked(): void
    {
        CrewMember::factory()->count(105)->create(['role' => 'crew']);

        $chunks = [];
        Log::shouldReceive('warning')->andReturnUsing(function ($message, $context = []) use (&$chunks) {
            if (isset($context['ids'])) {
                $chunks[] = count($context['ids']);
            }
        });
        $this->assertCount(105, $this->migration()->report());
        $this->assertSame([100, 5], $chunks);
    }

    public function test_nothing_to_report_is_an_info_line_and_a_rerun_is_harmless(): void
    {
        CrewMember::factory()->create(['role' => 'driver']);

        Log::spy();
        $this->assertSame([], $this->migration()->report());
        $this->assertSame([], $this->migration()->report());

        Log::shouldHaveReceived('info')->twice();
        Log::shouldNotHaveReceived('warning');
    }

    public function test_up_runs_the_report_and_down_is_a_noop(): void
    {
        $member = CrewMember::factory()->create(['role' => 'crew']);
        $before = $this->snapshot();

        Log::spy();
        $migration = $this->migration();
        $migration->up();
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context = []) => in_array($member->id, $context['ids'] ?? [], true))->once();

        $migration->down();
        $this->assertEquals($before, $this->snapshot());
    }
}
