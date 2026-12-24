<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\SampleOperationsSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * `dms:reset-operational-data`: deletes every vehicle, crew member, location and request, with the plans, trips and
 * field records that hang on them, then enters a complete sample set (`SampleOperationsSeeder`). Pre-operational use
 * only (owner request 2026-12-24). Users, roles, settings, customers, employees and the audit log stay.
 *
 * Without `--confirm=<database name>` it only counts. Everything runs in one transaction. On PostgreSQL it must run as
 * the table owner: the protected tables open only through the owner path of migration 021. Uploaded files stay on disk.
 */
class ResetOperationalData extends Command
{
    protected $signature = 'dms:reset-operational-data {--confirm= : Name of the database to reset; without it nothing changes}';

    protected $description = 'Delete all vehicles, crew, locations and requests (with plans and trips) and enter sample data (owner role)';

    /** Children first. */
    private const TABLES = [
        'trip_checklist_results', 'vehicle_blocks', 'trip_checklists', 'trip_check_ins', 'trip_loading_checks',
        'trip_loading_lines', 'trip_loading_documents', 'trip_readiness_warnings', 'field_event_reviews', 'field_uploads',
        'field_event_discards', 'field_events', 'plan_change_requests', 'plan_versions', 'trip_assignment_history',
        'trip_crew', 'trip_jobs', 'trip_stops', 'trips', 'shipments', 'distribution_plans', 'request_warnings',
        'request_approvals', 'request_attachments', 'request_items', 'request_locations', 'vehicle_attachments',
        'vehicles', 'crew_leaves', 'crew_members', 'locations', 'distribution_requests',
    ];

    public function handle(): int
    {
        $db = DB::connection();
        $database = basename((string) $db->getDatabaseName());
        $this->table(['Table', 'Rows'], collect(self::TABLES)->map(fn (string $table) => [$table, $db->table($table)->count()])->all());

        if ($this->option('confirm') !== $database) {
            $this->warn("Nothing changed. Back up first, then run again with --confirm={$database}");

            return $this->option('confirm') === null ? self::SUCCESS : self::INVALID;
        }

        $actor = User::query()->where('is_primary_super_admin', true)->where('is_active', true)->first();
        if ($actor === null) {
            $this->error('No active primary Super Admin: the sample requests need somebody who entered them.');

            return self::FAILURE;
        }

        try {
            $db->transaction(function () use ($db, $actor): void {
                $logins = $db->table('crew_members')->whereNotNull('user_id')->orderBy('created_at')->get(['user_id', 'role']);
                $counts = $this->deleteAll($db);
                $db->table('audit_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'action' => 'operations.data_reset',
                    'entity_type' => 'operations',
                    'after' => json_encode($counts),
                    'created_at' => now(),
                ]);

                Auth::setUser($actor);
                app(SampleOperationsSeeder::class)->fill($actor, $logins->groupBy('role')->map(fn ($rows) => $rows->pluck('user_id')->all())->all());
            });
        } catch (Throwable $e) {
            report($e);
            $this->error("Reset failed, nothing changed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->info('Done: old data deleted, sample data entered.');

        return self::SUCCESS;
    }

    /** @return array<string, int> rows deleted per table */
    private function deleteAll(Connection $db): array
    {
        if ($db->getDriverName() === 'pgsql') {
            // Slightly in the past: the guard compares with the start of this transaction.
            $db->select("select set_config('dms.retention_horizon', ?, true)", [now('UTC')->subSeconds(10)->format('Y-m-d H:i:s')]);
        }
        // Trips can be deleted from a draft plan only.
        $db->table('distribution_plans')->update(['status' => 'draft']);
        $db->table('locations')->update(['created_via_request_id' => null]);

        $counts = ['erp_sync_run_items' => $db->table('erp_sync_run_items')->whereNotNull('distribution_request_id')->delete()];
        foreach (self::TABLES as $table) {
            $counts[$table] = $table === 'field_events' ? $this->deleteFieldEvents($db) : $db->table($table)->delete();
        }

        return $counts;
    }

    /** A resent event points at the original (RESTRICT): delete the newest link of each chain first. */
    private function deleteFieldEvents(Connection $db): int
    {
        $total = 0;
        do {
            $originals = $db->table('field_events')->whereNotNull('resend_of_event_id')->pluck('resend_of_event_id')->all();
            $total += $deleted = $db->table('field_events')->whereNotIn('id', $originals)->delete();
        } while ($deleted > 0);

        return $total;
    }
}
