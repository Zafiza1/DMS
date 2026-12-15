<?php

namespace App\Domain\Fleet\Crew\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Fleet\Crew\Exceptions\CrewProblem;
use App\Domain\Fleet\Models\CrewLeave;
use App\Domain\Fleet\Models\CrewMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Leave periods of a crew member: inclusive whole days, never overlapping (FR-021). The reason is sensitive and never audited. */
class CrewLeaveService
{
    public function create(User $actor, CrewMember $crew, string $from, string $to, ?string $reason): CrewLeave
    {
        return DB::transaction(function () use ($actor, $crew, $from, $to, $reason) {
            // Serialise leave writes of one crew member so two requests cannot both pass the overlap check.
            CrewMember::query()->whereKey($crew->getKey())->lockForUpdate()->first();

            $overlaps = CrewLeave::query()->where('crew_member_id', $crew->id)
                ->whereDate('from_date', '<=', $to)->whereDate('to_date', '>=', $from)->exists();
            if ($overlaps) {
                throw CrewProblem::leaveOverlap();
            }

            $leave = CrewLeave::create([
                'crew_member_id' => $crew->id, 'from_date' => $from, 'to_date' => $to,
                'reason' => $reason, 'created_by' => $actor->getKey(),
            ]);
            AuditLogger::record('crew.leave_created', $crew, null, ['leave_id' => $leave->id, 'from' => $from, 'to' => $to, 'has_reason' => $reason !== null]);

            return $leave;
        });
    }

    public function delete(CrewMember $crew, CrewLeave $leave): void
    {
        DB::transaction(function () use ($crew, $leave) {
            $before = ['leave_id' => $leave->id, 'from' => $leave->from_date->toDateString(), 'to' => $leave->to_date->toDateString()];
            $leave->delete();
            AuditLogger::record('crew.leave_deleted', $crew, $before, null);
        });
    }
}
