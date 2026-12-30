<?php

namespace App\Console\Commands;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Models\CrewMember;
use App\Domain\MasterData\Models\Employee;
use App\Domain\Planning\Enums\PlanStatus;
use App\Domain\Planning\Enums\TripStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * `dms:remove-manual-crew`: clears the drivers and crew typed into DMS (owner request 2026-12-30: dummy data, the real
 * people come from the ERP), together with their employee record. Someone who was never on a trip is deleted. Someone on
 * finished trips only is deactivated, so the history stays whole. Someone on an open trip is left alone and named.
 * People of the ERP, employees who are not crew, and login accounts are never touched.
 *
 * Without `--confirm=<database name>` it does the same work and rolls it back. On PostgreSQL it runs as the table owner.
 */
class RemoveManualCrew extends Command
{
    protected $signature = 'dms:remove-manual-crew {--confirm= : Name of the database to change; without it nothing changes}';

    protected $description = 'Delete the drivers and crew that are not from the ERP; used ones are deactivated or kept (owner role)';

    public function handle(): int
    {
        $database = basename((string) DB::connection()->getDatabaseName());
        $confirmed = $this->option('confirm') === $database;

        try {
            DB::beginTransaction();
            $rows = $this->plan();
            $rows->each(fn (array $row) => $this->apply($row['crew'], $row['action']));
            $confirmed ? DB::commit() : DB::rollBack();
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);
            $this->error("Failed, nothing changed: {$e->getMessage()}");

            return self::FAILURE;
        }

        $this->table(['Name', 'Role', 'Login', 'Action', 'Reason'], $rows->map(fn (array $row) => [
            $row['crew']->name, $row['crew']->role->value, $row['login'] ?? '-', $row['action'], $row['reason'],
        ])->all());
        $count = $rows->countBy('action');
        $this->line(sprintf('Delete: %d. Deactivate: %d. Keep: %d. Crew from the ERP (untouched): %d. Employees typed into DMS who are not crew (untouched): %d.',
            $count->get('delete', 0), $count->get('deactivate', 0), $count->get('keep', 0),
            CrewMember::query()->whereHas('employee', fn ($q) => $q->whereNotNull('erp_employee_id'))->count(),
            Employee::query()->whereNull('erp_employee_id')->whereDoesntHave('crew')->count()));
        $this->line('A login in the list stays, but opens the field app again only after it is connected to an ERP employee.');

        if (! $confirmed) {
            $this->warn("Nothing changed. Back up first, then run again with --confirm={$database}");

            return $this->option('confirm') === null ? self::SUCCESS : self::INVALID;
        }
        $this->info('Done.');

        return self::SUCCESS;
    }

    /** @return Collection<int, array{crew: CrewMember, login: ?string, action: string, reason: string}> */
    private function plan(): Collection
    {
        $onTrips = DB::table('trip_crew')->distinct()->pluck('crew_member_id')->flip();
        $onOpenTrips = DB::table('trip_crew')->join('trips', 'trips.id', '=', 'trip_crew.trip_id')->join('distribution_plans', 'distribution_plans.id', '=', 'trips.plan_id')
            ->whereNotIn('distribution_plans.status', [PlanStatus::Superseded->value, PlanStatus::Cancelled->value])
            ->whereNotIn('trips.status', [TripStatus::Closed->value, TripStatus::Cancelled->value])
            ->distinct()->pluck('trip_crew.crew_member_id')->flip();

        return CrewMember::query()->with(['employee', 'user'])
            ->whereDoesntHave('employee', fn ($q) => $q->whereNotNull('erp_employee_id'))
            ->orderBy('name')->lockForUpdate()->get()
            ->map(fn (CrewMember $crew): array => ['crew' => $crew, 'login' => $crew->user?->username] + match (true) {
                $onOpenTrips->has($crew->id) => ['action' => 'keep', 'reason' => 'on an open trip'],
                $onTrips->has($crew->id) => ['action' => 'deactivate', 'reason' => 'on finished trips'],
                default => ['action' => 'delete', 'reason' => 'never on a trip'],
            });
    }

    private function apply(CrewMember $crew, string $action): void
    {
        if ($action === 'keep') {
            return;
        }
        $before = ['name' => $crew->name, 'role' => $crew->role->value, 'is_active' => $crew->is_active, 'user_id' => $crew->user_id];
        $employee = $crew->employee;
        if ($action === 'deactivate') {
            $crew->update(['is_active' => false]);
            $employee?->update(['is_active' => false]);
            AuditLogger::record('crew.updated', $crew, $before, ['is_active' => false] + $before);

            return;
        }
        $crew->delete();
        AuditLogger::record('crew.deleted', $crew, $before, null);
        if ($employee !== null) {
            $employee->delete();
            AuditLogger::record('employee.deleted', $employee, ['employee_no' => $employee->employee_no, 'name' => $employee->name], null);
        }
    }
}
