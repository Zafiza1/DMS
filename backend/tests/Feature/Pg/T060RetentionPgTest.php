<?php

namespace Tests\Feature\Pg;

use App\Domain\Requests\Models\DistributionRequest;
use Illuminate\Contracts\Foundation\MaintenanceMode as MaintenanceModeContract;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Tests\Support\PgTestCase;

/**
 * T-060 (independent QA): the owner-only retention path and the owner-only rollback commands, on PostgreSQL.
 * Covers T-041 F7 (dms:migration-013-rollback fails as dms_app, succeeds as dms_owner) and the retention rule
 * "owner, inside a transaction, with dms.retention_horizon, only rows older than the horizon".
 */
#[Group('pgsql')]
#[Group('pg-owner')]
class T060RetentionPgTest extends PgTestCase
{
    use DatabaseTransactions;

    private function auditRow(string $age): string
    {
        $id = (string) Str::uuid();
        DB::insert("insert into audit_logs (id, action, entity_type, created_at) values (?, 't060.retention', 'test', now() - ?::interval)", [$id, $age]);

        return $id;
    }

    private function horizon(?string $olderThan): void
    {
        DB::selectOne(
            "select set_config('dms.retention_horizon', coalesce(to_char((now() at time zone 'UTC') - ?::interval, 'YYYY-MM-DD HH24:MI:SS'), ''), true)",
            [$olderThan]
        );
    }

    private function deleteRefused(string $id): void
    {
        DB::beginTransaction();
        try {
            DB::delete('delete from audit_logs where id = ?', [$id]);
            $this->fail('the retention guard must refuse this delete');
        } catch (QueryException $e) {
            $this->assertSame('DM001', $e->errorInfo[0] ?? null, $e->getMessage());
        } finally {
            DB::rollBack();
        }
    }

    public function test_owner_deletes_only_rows_older_than_the_horizon(): void
    {
        $old = $this->auditRow('400 days');
        $mid = $this->auditRow('100 days');
        $new = $this->auditRow('1 day');

        $this->horizon(null);
        $this->deleteRefused($old);

        $this->horizon('365 days');
        $this->deleteRefused($mid);
        $this->deleteRefused($new);
        $this->assertSame(1, DB::delete('delete from audit_logs where id = ?', [$old]));

        $this->assertSame(0, DB::table('audit_logs')->where('id', $old)->count());
        $this->assertSame(2, DB::table('audit_logs')->whereIn('id', [$mid, $new])->count(), 'newer rows survive');
    }

    public function test_a_bulk_retention_delete_removes_exactly_the_aged_rows_and_never_a_young_one(): void
    {
        $aged = [$this->auditRow('500 days'), $this->auditRow('450 days')];
        $young = $this->auditRow('10 days');

        $this->horizon('365 days');
        DB::beginTransaction();
        try {
            DB::delete("delete from audit_logs where action = 't060.retention'"); // includes the young row: the whole statement must fail
            $this->fail('a statement that touches a row newer than the horizon must fail as a whole');
        } catch (QueryException $e) {
            $this->assertSame('DM001', $e->errorInfo[0] ?? null);
        } finally {
            DB::rollBack();
        }
        $this->assertSame(3, DB::table('audit_logs')->where('action', 't060.retention')->count(), 'all-or-nothing');

        $this->assertSame(2, DB::delete("delete from audit_logs where action = 't060.retention' and created_at < now() - interval '365 days'"));
        $this->assertTrue(DB::table('audit_logs')->where('id', $young)->exists());
        $this->assertSame(0, DB::table('audit_logs')->whereIn('id', $aged)->count());
    }

    public function test_the_horizon_is_transaction_local_and_does_not_leak_to_the_next_transaction(): void
    {
        $id = $this->auditRow('400 days');
        DB::commit(); // leave the test transaction so that set_config(..., true) really ends with its own transaction
        try {
            DB::beginTransaction();
            $this->horizon('365 days');
            DB::commit();

            DB::beginTransaction();
            $this->assertSame('', (string) DB::selectOne("select coalesce(current_setting('dms.retention_horizon', true), '') as h")->h, 'a new transaction starts with no horizon');
            DB::rollBack();
        } finally {
            DB::beginTransaction();
            $this->horizon('365 days');
            DB::delete('delete from audit_logs where id = ?', [$id]);
            DB::commit();
            DB::beginTransaction(); // let DatabaseTransactions roll back its own (now empty) transaction
        }
        $this->assertSame(0, DB::table('audit_logs')->where('id', $id)->count());
    }

    public function test_dms_app_cannot_delete_even_with_a_horizon_it_sets_itself(): void
    {
        $app = DB::connection('pgsql_app');
        $app->beginTransaction();
        try {
            $app->selectOne("select set_config('dms.retention_horizon', '2999-01-01 00:00:00', true)");
            $app->delete('delete from audit_logs where false');
            $this->fail('dms_app has no DELETE privilege on audit_logs');
        } catch (QueryException $e) {
            $this->assertSame('42501', $e->errorInfo[0] ?? null);
        } finally {
            $app->rollBack();
        }
    }

    // ---- T-041 F7: dms:migration-013-rollback is an owner command -------------------------------------------------

    private function setMaintenance(bool $down): void
    {
        $this->app->instance(MaintenanceModeContract::class, new class($down) implements MaintenanceModeContract
        {
            public function __construct(private bool $down) {}

            public function activate(array $payload): void
            {
                $this->down = true;
            }

            public function deactivate(): void
            {
                $this->down = false;
            }

            public function active(): bool
            {
                return $this->down;
            }

            public function data(): array
            {
                return [];
            }
        });
    }

    private function migrated013(): array
    {
        $request = DistributionRequest::factory()->create()->id;
        $stop = (string) Str::uuid();
        DB::table('request_locations')->insert([
            'id' => $stop, 'distribution_request_id' => $request, 'seq' => 1, 'role' => 'pickup',
            'location_name' => 'T060 Gudang', 'address' => 'Jl. T060 1',
            'created_at' => '2026-11-01 10:00:00', 'updated_at' => '2026-11-01 10:00:00',
        ]);
        (require database_path('migrations/2026_12_05_130000_013_locations_from_request_stops.php'))->linkStops();
        $this->assertNotNull(DB::table('request_locations')->where('id', $stop)->value('location_id'), 'precondition: the stop is linked');

        return [$stop, DB::table('request_locations')->where('id', $stop)->value('location_id')];
    }

    public function test_migration_013_rollback_succeeds_as_the_owner(): void
    {
        [$stop, $location] = $this->migrated013();
        $this->setMaintenance(true);

        $exit = Artisan::call('dms:migration-013-rollback', ['--force' => true, '--reason' => 'T-060 owner run']);

        $this->assertSame(0, $exit, Artisan::output());
        $this->assertNull(DB::table('request_locations')->where('id', $stop)->value('location_id'));
        $this->assertFalse(DB::table('locations')->where('id', $location)->exists());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'migration.013.rollback')->count());
        $this->assertSame('dms_owner', DB::table('audit_logs')->where('action', 'migration.013.rollback')->value(DB::raw("after::jsonb->>'db_user'")));
    }

    public function test_migration_013_rollback_fails_as_dms_app_and_changes_nothing(): void
    {
        $default = DB::getDefaultConnection();
        $this->setMaintenance(true);
        DB::setDefaultConnection('pgsql_app');
        try {
            $this->assertSame('dms_app', DB::selectOne('select current_user as u')->u);
            try {
                $exit = Artisan::call('dms:migration-013-rollback', ['--force' => true, '--reason' => 'T-060 app run']);
                $this->fail('dms_app must not be able to run the rollback (exit '.$exit.')');
            } catch (QueryException $e) {
                $this->assertSame('42501', $e->errorInfo[0] ?? null, $e->getMessage());
            }
        } finally {
            DB::setDefaultConnection($default);
        }
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'migration.013.rollback')->count());
    }

    public function test_migration_013_rollback_refuses_outside_maintenance_mode_as_the_owner(): void
    {
        [$stop] = $this->migrated013();
        $this->setMaintenance(false);

        $exit = Artisan::call('dms:migration-013-rollback', ['--force' => true, '--reason' => 'T-060']);

        $this->assertNotSame(0, $exit);
        $this->assertStringContainsString('maintenance', Artisan::output());
        $this->assertNotNull(DB::table('request_locations')->where('id', $stop)->value('location_id'), 'nothing was rolled back');
    }
}
