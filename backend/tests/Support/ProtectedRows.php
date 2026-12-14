<?php

namespace Tests\Support;

use App\Domain\Field\Models\FieldEvent;
use App\Domain\Field\Models\FieldEventDiscard;
use App\Domain\Identity\Models\RoleChangeRequest;
use App\Domain\Identity\Models\RoleMigrationBatch;
use App\Domain\Planning\Models\DistributionPlan;
use App\Domain\Requests\Models\DistributionRequest;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Deterministic rows for the tables protected by migration 021 (T-046), and the assertion that a trigger (not
 * a constraint) refused a statement. PostgreSQL: SQLSTATE DM001; SQLite: the RAISE(ABORT) message.
 */
trait ProtectedRows
{
    use ErpFixtures, ReadinessFixtures;

    /** @return string[] append-only tables of migration 021 */
    public static function appendOnlyTables(): array
    {
        return [
            'audit_logs', 'plan_versions', 'field_events', 'field_event_discards', 'erp_sync_run_items', 'request_approvals',
            'user_role_snapshots', 'user_status_snapshots', 'role_permission_snapshots',
            'trip_checklists', 'trip_checklist_results', 'trip_check_ins',
            'setup_mode_closures',
        ];
    }

    /** @return string[] tables of migration 027 that refuse UPDATE but are deleted by design (no DELETE or TRUNCATE trigger) */
    public static function noUpdateTables(): array
    {
        return ['pending_credentials'];
    }

    /** @return string[] column-guarded tables of migration 021 (UPDATE guard; `roles` has its own function) */
    public static function guardedTables(): array
    {
        return [
            'field_uploads', 'field_event_reviews', 'field_assist_sessions', 'field_devices', 'trip_assignment_history',
            'role_change_requests', 'role_migration_batches', 'checklist_item_changes', 'roles',
        ];
    }

    /** @return array<string, array{0:string}> */
    public static function appendOnlyProvider(): array
    {
        return array_combine(self::appendOnlyTables(), array_map(fn ($t) => [$t], self::appendOnlyTables()));
    }

    /** @return array<string, mixed> primary key columns of one fresh row of the table */
    protected function protectedRow(string $table): array
    {
        $id = (string) Str::uuid();
        switch ($table) {
            case 'audit_logs':
                DB::table($table)->insert(['id' => $id, 'action' => 'test.row', 'entity_type' => 'test', 'created_at' => now()->subDays(200)]);

                return ['id' => $id];
            case 'plan_versions':
                DB::table($table)->insert(['id' => $id, 'plan_id' => DistributionPlan::factory()->create()->id, 'version' => 1, 'snapshot' => '{}', 'created_at' => now()->subDays(200)]);

                return ['id' => $id];
            case 'field_events':
                return ['id' => FieldEvent::factory()->create(['received_at' => now()->subDays(200)])->id];
            case 'field_event_discards':
                return ['id' => FieldEventDiscard::factory()->create(['received_at' => now()->subDays(200)])->id];
            case 'erp_sync_run_items':
                $this->erpConnection();

                return ['id' => $this->erpItem($this->erpRun()->id, ['created_at' => now()->subDays(200)])->id];
            case 'request_approvals':
                DB::table($table)->insert(['id' => $id, 'distribution_request_id' => DistributionRequest::factory()->create()->id,
                    'approver_user_id' => User::factory()->create()->id, 'action' => 'approved', 'decided_at' => now()->subDays(200)]);

                return ['id' => $id];
            case 'user_role_snapshots':
            case 'user_status_snapshots':
            case 'role_permission_snapshots':
                $batch = RoleMigrationBatch::factory()->create()->id;
                $user = User::factory()->create()->id;
                $role = $this->insertRole('snap-'.substr($id, 0, 8));
                $row = ['batch_id' => $batch];
                if ($table === 'user_role_snapshots') {
                    $row += ['user_id' => $user, 'role_id' => $role];
                } elseif ($table === 'user_status_snapshots') {
                    $row += ['user_id' => $user, 'was_active' => true];
                } else {
                    $permission = (string) Str::uuid();
                    DB::table('permissions')->insert(['id' => $permission, 'code' => 'p.'.substr($id, 0, 8)]);
                    $row += ['role_id' => $role, 'permission_id' => $permission];
                }
                DB::table($table)->insert($row);

                return $table === 'user_status_snapshots' ? ['batch_id' => $batch, 'user_id' => $user] : array_diff_key($row, ['was_active' => 1]);
            case 'trip_checklists':
                return ['id' => $this->tripChecklist(['received_at' => now()->subDays(200)])->id];
            case 'trip_checklist_results':
                return ['id' => $this->checklistResult($this->tripChecklist()->id)->id];
            case 'trip_check_ins':
                return ['id' => $this->checkIn(['received_at' => now()->subDays(200)])->id];
            case 'setup_mode_closures':
                if (! DB::table($table)->where('id', 1)->exists()) {
                    DB::table($table)->insert(['id' => 1, 'closed_at' => now()->subDays(200),
                        'manager_signoff_id' => User::factory()->create()->id, 'super_admin_signoff_id' => User::factory()->create()->id,
                        'super_admin_count' => 1, 'manager_count' => 1]);
                }

                return ['id' => 1];
            case 'pending_credentials':
                $request = RoleChangeRequest::factory()->create();
                DB::table($table)->insert(['role_change_request_id' => $request->id, 'new_email' => 'p'.substr($id, 0, 8).'@x.test',
                    'password_hash' => 'hash', 'sets_password' => true, 'created_at' => now()]);

                return ['role_change_request_id' => $request->id];
        }
        throw new \InvalidArgumentException("No fixture for {$table}");
    }

    protected function insertRole(string $code, array $extra = []): string
    {
        $id = (string) Str::uuid();
        DB::table('roles')->insert(array_merge(['id' => $id, 'code' => $code, 'name' => $code], $extra));

        return $id;
    }

    /** Asserts the statement fails because of a trigger of migration 021 (and not a constraint). */
    protected function assertTriggerRefuses(callable $statement, string $message): void
    {
        try {
            DB::transaction($statement);
        } catch (QueryException $e) {
            if (DB::getDriverName() === 'pgsql') {
                $this->assertSame('DM001', $e->errorInfo[0] ?? null, $message.': '.$e->getMessage());
            } else {
                $this->assertMatchesRegularExpression('/not allowed|immutable|cannot be changed|no self grant|only trips/i', $e->getMessage(), $message);
            }

            return;
        }
        $this->fail($message.' (the statement succeeded)');
    }
}
